<?php

namespace App\Domain\Payment\Actions;

use App\Domain\ActivityLog\ActivityRecorder;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\MasterData\Models\PaymentType;
use App\Domain\Notification\Notifications\PaymentRequestSubmitted;
use App\Domain\Notification\Support\Notifier;
use App\Domain\Payment\Enums\PaymentRequestStatus;
use App\Domain\Payment\Enums\PaymentTermStatus;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Payment\Models\PaymentTerm;
use App\Domain\Payment\Support\Money;
use App\Domain\Shared\Actions\StoreAttachment;
use App\Domain\Shared\Enums\DocumentCategory;
use App\Domain\Shared\Support\ReferenceNumber;
use App\Domain\User\Enums\Role;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Membuat atau mengubah pengajuan pembayaran (FR-PAY-01..05).
 *
 * - Tidak ada draft: pengajuan baru langsung Belum dibayar (FR-PAY-04).
 * - Total = jumlah nominal termin (FR-PAY-02, BRL-11).
 * - Rekening diisi pengguna dengan `payments.view_bank`; pengguna lain (Superadmin)
 *   memakai rekening talent apa adanya dan tidak dapat mengubahnya (BRL-17).
 * - Dokumen wajib mengikuti jenis pembayaran; KTP/NPWP diambil dari profil talent (FR-PAY-03).
 * - Pengajuan yang sudah memiliki termin dibayar tidak dapat diubah (BRL-10).
 */
class SavePaymentRequest
{
    public const MAX_TERMS = 12;

    public const FOLDER = 'payment-request';

    public function __construct(
        private readonly ActivityRecorder $recorder,
        private readonly StoreAttachment $attachments,
        private readonly RecalculatePaymentRequestStatus $recalculate,
        private readonly Notifier $notifier,
    ) {}

    /**
     * @param  array<string, mixed>  $data  payment_type_id, reason, recipient_name, bank_*, terms[{name, amount, due_date}]
     * @param  list<array{category: string, file: UploadedFile}>  $documents
     */
    public function create(Collaboration $collaboration, array $data, array $documents, User $user): PaymentRequest
    {
        $type = PaymentType::query()->findOrFail($data['payment_type_id']);
        $bank = $this->bankData($collaboration, $data, $user, null);
        $this->ensureRequiredDocuments($collaboration, $type, $documents, null);

        return DB::transaction(function () use ($collaboration, $data, $documents, $user, $type, $bank) {
            $request = new PaymentRequest([
                'payment_type_id' => $type->id,
                'reason' => trim((string) $data['reason']),
                'recipient_name' => trim((string) $data['recipient_name']),
                ...$bank,
            ]);
            $request->reference_no = ReferenceNumber::next('PAY', 5);
            $request->total_amount = Money::fromCents($this->sumTerms($data['terms']));
            $request->status = PaymentRequestStatus::Unpaid;
            $request->created_by = $user->id;
            $request->collaboration()->associate($collaboration);
            $request->save();

            foreach (array_values($data['terms']) as $index => $term) {
                $this->newTerm($request, $index + 1, $term)->save();
            }

            $this->storeDocuments($request, $documents, $user);
            $this->recorder->action($request, 'terms_set', 'Termin: '.$this->describeTerms($request->terms()->get()));
            $this->notifier->send(Notifier::role(Role::Finance), new PaymentRequestSubmitted($request), $user);

            return $request;
        });
    }

    /**
     * @param  array<string, mixed>  $data  sama dengan create(); termin lama dikenali dari `ulid`.
     * @param  list<array{category: string, file: UploadedFile}>  $documents
     */
    public function update(PaymentRequest $request, array $data, array $documents, User $user): PaymentRequest
    {
        return DB::transaction(function () use ($request, $data, $documents, $user) {
            $request = PaymentRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();

            if (! $request->isEditable()) {
                throw ValidationException::withMessages(['terms' => 'Pengajuan yang sudah memiliki termin dibayar atau sudah dibatalkan tidak dapat diubah.']);
            }

            $collaboration = $request->collaboration;
            $type = PaymentType::query()->findOrFail($data['payment_type_id']);
            $this->ensureRequiredDocuments($collaboration, $type, $documents, $request);

            $request->fill([
                'payment_type_id' => $type->id,
                'reason' => trim((string) $data['reason']),
                'recipient_name' => trim((string) $data['recipient_name']),
                ...$this->bankData($collaboration, $data, $user, $request),
            ]);
            $request->save();

            $before = $this->describeTerms($request->terms()->get());
            $this->syncTerms($request, $data['terms']);
            $this->recalculate->handle($request);
            $after = $this->describeTerms($request->terms()->get());

            if ($before !== $after) {
                $this->recorder->changes($request, 'Termin diubah', ['terms' => $after], ['terms' => $before]);
            }

            $this->storeDocuments($request, $documents, $user);

            return $request;
        });
    }

    /** Teks dirapikan; isian kosong menjadi null. */
    public static function clean(?string $value): ?string
    {
        $value = $value === null ? null : trim($value);

        return $value === '' ? null : $value;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{bank_name: string|null, bank_account_number: string|null, bank_account_holder: string|null}
     */
    private function bankData(Collaboration $collaboration, array $data, User $user, ?PaymentRequest $existing): array
    {
        if ($user->can('payments.view_bank')) {
            return [
                'bank_name' => self::clean($data['bank_name'] ?? null),
                'bank_account_number' => self::clean($data['bank_account_number'] ?? null),
                'bank_account_holder' => self::clean($data['bank_account_holder'] ?? null),
            ];
        }

        // Tanpa izin melihat rekening: pakai rekening yang sudah ada, atau salin dari talent.
        if ($existing) {
            return [
                'bank_name' => $existing->bank_name,
                'bank_account_number' => $existing->bank_account_number,
                'bank_account_holder' => $existing->bank_account_holder,
            ];
        }

        $talent = $collaboration->talent;
        if (blank($talent->bank_account_number) || blank($talent->bank_name)) {
            throw ValidationException::withMessages([
                'bank_account_number' => 'Talent belum memiliki data rekening. Minta Admin melengkapi Data Sensitif talent lebih dulu.',
            ]);
        }

        return [
            'bank_name' => $talent->bank_name,
            'bank_account_number' => $talent->bank_account_number,
            'bank_account_holder' => $talent->bank_account_holder,
        ];
    }

    /**
     * @param  list<array{category: string, file: UploadedFile}>  $documents
     */
    private function ensureRequiredDocuments(Collaboration $collaboration, PaymentType $type, array $documents, ?PaymentRequest $existing): void
    {
        $uploaded = collect($documents)->pluck('category')
            ->merge($existing?->attachments()->pluck('category')->map(fn ($c) => $c instanceof DocumentCategory ? $c->value : $c) ?? [])
            ->unique();

        $missing = [];
        foreach ($type->requiredDocuments() as $category) {
            $available = $category->isSensitive()
                // KTP/NPWP ditampilkan dari profil talent, tidak diunggah ulang (FR-PAY-03).
                ? $collaboration->talent->identityDocument($category) !== null
                : $uploaded->contains($category->value);

            if (! $available) {
                $missing[] = $category->isSensitive() ? "{$category->label()} (lengkapi di Data Sensitif talent)" : $category->label();
            }
        }

        if ($missing !== []) {
            throw ValidationException::withMessages([
                'documents' => "Dokumen wajib untuk {$type->name} belum lengkap: ".implode(', ', $missing).'.',
            ]);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $terms
     */
    private function syncTerms(PaymentRequest $request, array $terms): void
    {
        $existing = $request->terms()->get()->keyBy('ulid');
        $keep = [];

        // Urutan sementara di luar rentang agar unique (request, sequence) tidak bentrok saat diurutkan ulang.
        foreach ($existing as $term) {
            $term->sequence += 1000;
            $term->save();
        }

        foreach (array_values($terms) as $index => $data) {
            $term = isset($data['ulid']) ? $existing->get($data['ulid']) : null;

            if ($term) {
                $term->fill([
                    'sequence' => $index + 1,
                    'name' => trim((string) $data['name']),
                    'amount' => Money::fromCents(Money::toCents($data['amount'])),
                    'due_date' => $data['due_date'] ?? null,
                ]);
                if ($term->isDirty('due_date')) {
                    // Jatuh tempo baru: termin boleh masuk ringkasan pengingat lagi.
                    $term->forceFill(['due_soon_notified_at' => null, 'overdue_notified_at' => null]);
                }
                $term->save();
                $keep[] = $term->id;
            } else {
                $this->newTerm($request, $index + 1, $data)->save();
            }
        }

        $existing->reject(fn (PaymentTerm $term) => in_array($term->id, $keep, true))
            ->each(function (PaymentTerm $term) {
                $term->attachments->each(fn ($file) => $this->attachments->delete($file));
                $term->delete();
            });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function newTerm(PaymentRequest $request, int $sequence, array $data): PaymentTerm
    {
        $term = $request->terms()->make([
            'sequence' => $sequence,
            'name' => trim((string) $data['name']),
            'amount' => Money::fromCents(Money::toCents($data['amount'])),
            'due_date' => $data['due_date'] ?? null,
        ]);
        $term->status = PaymentTermStatus::Unpaid;

        return $term;
    }

    /**
     * @param  list<array<string, mixed>>  $terms
     */
    private function sumTerms(array $terms): int
    {
        return array_sum(array_map(fn (array $term) => Money::toCents($term['amount']), $terms));
    }

    /**
     * @param  Collection<int, PaymentTerm>  $terms
     */
    private function describeTerms(Collection $terms): string
    {
        return $terms->map(fn (PaymentTerm $term) => $term->name.' '.Money::format($term->amount)
            .($term->due_date ? ' (jatuh tempo '.$term->due_date->translatedFormat('d M Y').')' : ''))
            ->implode('; ');
    }

    /**
     * @param  list<array{category: string, file: UploadedFile}>  $documents
     */
    private function storeDocuments(PaymentRequest $request, array $documents, User $user): void
    {
        foreach ($documents as $document) {
            $category = DocumentCategory::from($document['category']);
            $file = $this->attachments->handle($request, self::FOLDER, $document['file'], $category, $user);
            $this->recorder->action($request, 'document_uploaded', "Dokumen {$category->label()} diunggah", ['file' => $file->original_name]);
        }
    }
}
