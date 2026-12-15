<?php

namespace App\Domain\Talent\Actions;

use App\Domain\ActivityLog\ActivityRecorder;
use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Payment\Models\PaymentTerm;
use App\Domain\Shared\Models\Attachment;
use App\Domain\Shipment\Models\Shipment;
use App\Domain\Talent\Enums\TalentStatus;
use App\Domain\Talent\Models\Talent;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\ActivityLogStatus;
use Spatie\Activitylog\Models\Activity;

/**
 * FR-PDP-03/04: anonimisasi talent atas permintaan yang sah (UU PDP). Tidak dapat
 * dibatalkan. Identitas, kontak, alamat, akun sosial, NPWP, rekening, dan file
 * KTP/NPWP dihapus; akun portal dinonaktifkan. Kerja sama, konten, dan angka
 * pembayaran tetap ada agar laporan dan catatan keuangan utuh.
 *
 * Keputusan (rencana QA 15 Des 2026):
 * - A1: ditolak bila masih ada kerja sama aktif atau termin belum dibayar.
 * - A2: pengajuan pembayaran menyimpan nama penerima dan bank sebagai catatan
 *   keuangan; nomor rekening dan nama pemilik rekening dikosongkan.
 * - A3: nilai data pribadi di activity log lama diganti [dianonimkan], pengecualian
 *   dari FR-LOG-05 yang dicatat di entri log anonimisasi itu sendiri.
 */
class AnonymizeTalent
{
    public const MASK = '[dianonimkan]';

    /** Kerja sama yang masih berjalan atau bisa dilanjutkan. */
    private const ACTIVE_COLLABORATIONS = [CollaborationStatus::Agreed, CollaborationStatus::InProgress, CollaborationStatus::OnHold];

    /** Kunci nilai di activity log yang berisi data pribadi talent. */
    private const PERSONAL_LOG_KEYS = [
        'name', 'email', 'phone', 'internal_notes', 'username', 'url',
        'recipient_name', 'recipient_phone', 'address_line', 'address_text', 'postal_code', 'label',
    ];

    public function __construct(private readonly ActivityRecorder $recorder) {}

    /**
     * Alasan penolakan, atau null bila talent boleh dianonimkan.
     */
    public static function blocker(Talent $talent): ?string
    {
        if ($talent->anonymized_at !== null) {
            return 'Talent ini sudah dianonimkan.';
        }

        $active = $talent->collaborations()->whereIn('status', array_map(fn ($s) => $s->value, self::ACTIVE_COLLABORATIONS))->count();
        if ($active > 0) {
            return "Masih ada {$active} kerja sama aktif (Disepakati, Berjalan, atau Ditunda). Selesaikan atau batalkan dulu.";
        }

        $unpaid = PaymentTerm::query()
            ->outstanding()
            ->whereHas('paymentRequest.collaboration', fn (Builder $c) => $c->where('talent_id', $talent->id))
            ->count();
        if ($unpaid > 0) {
            return "Masih ada {$unpaid} termin pembayaran yang belum dibayar.";
        }

        return null;
    }

    public function handle(Talent $talent, string $confirmName, string $reason, User $actor): void
    {
        if (trim($confirmName) !== trim($talent->name)) {
            throw ValidationException::withMessages(['confirm_name' => 'Nama yang diketik tidak sama dengan nama talent.']);
        }

        if ($blocker = self::blocker($talent)) {
            throw ValidationException::withMessages(['confirm_name' => $blocker]);
        }

        $filesToDelete = [];

        DB::transaction(function () use ($talent, $reason, $actor, &$filesToDelete) {
            $talent->loadMissing(['socialAccounts', 'addresses', 'user', 'attachments']);
            $originalName = $talent->name;
            $usernames = $talent->socialAccounts->pluck('username')->filter()->all();
            $shipmentIds = Shipment::query()->whereHas('collaboration', fn (Builder $c) => $c->where('talent_id', $talent->id))->pluck('id');

            // Perubahan di bawah tidak boleh tercatat dengan nilai lamanya (data pribadi).
            $logStatus = app(ActivityLogStatus::class);
            $logStatus->disable();

            try {
                $talent->socialAccounts()->delete();
                $talent->addresses()->delete();

                $filesToDelete = $talent->attachments->map(fn (Attachment $a) => [$a->disk, $a->path])->all();
                $talent->attachments()->delete();

                $talent->invitations()->update([
                    'email' => 'anonim+'.$talent->id.'@invalid.local',
                    'revoked_at' => DB::raw('coalesce(revoked_at, CURRENT_TIMESTAMP)'),
                ]);

                Shipment::query()->whereIn('id', $shipmentIds)->update([
                    'recipient_name' => self::MASK,
                    'recipient_phone' => self::MASK,
                    'address_text' => self::MASK,
                ]);

                PaymentRequest::query()
                    ->whereHas('collaboration', fn (Builder $c) => $c->where('talent_id', $talent->id))
                    ->each(fn (PaymentRequest $p) => $p->forceFill(['bank_account_number' => null, 'bank_account_holder' => null])->saveQuietly());

                if ($user = $talent->user) {
                    $user->forceFill([
                        'name' => 'Talent anonim #'.$talent->id,
                        'email' => 'anonim+'.$talent->id.'@invalid.local',
                        'password' => Str::random(64),
                        'remember_token' => null,
                        'is_active' => false,
                    ])->saveQuietly();
                    DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
                    $user->notifications()->delete();
                }

                $talent->forceFill([
                    'name' => 'Talent anonim #'.$talent->id,
                    'email' => null,
                    'phone' => null,
                    'npwp' => null,
                    'bank_name' => null,
                    'bank_account_number' => null,
                    'bank_account_holder' => null,
                    'internal_notes' => null,
                    'status' => TalentStatus::Inactive,
                    'anonymized_at' => now(),
                    'anonymized_by' => $actor->id,
                ])->saveQuietly();

                $this->scrubActivityLog($talent, $shipmentIds->all(), [$originalName, ...$usernames]);
                $this->scrubNotifications($originalName);
            } finally {
                $logStatus->enable();
            }

            $this->recorder->action(
                $talent,
                'anonymized',
                'Talent dianonimkan',
                [
                    'Alasan' => $reason,
                    'Catatan' => 'Data pribadi pada riwayat lama talent ini diganti '.self::MASK.' sesuai UU PDP.',
                ],
                $actor,
            );
        });

        // File dihapus setelah transaksi berhasil, agar tidak hilang bila transaksi gagal.
        foreach ($filesToDelete as [$disk, $path]) {
            Storage::disk($disk)->delete($path);
        }
    }

    /**
     * @param  list<int>  $shipmentIds
     * @param  list<string>  $needles  Nama dan username yang dihapus dari deskripsi log.
     */
    private function scrubActivityLog(Talent $talent, array $shipmentIds, array $needles): void
    {
        $subjects = Activity::query()
            ->where(fn (Builder $q) => $q
                ->where(fn (Builder $t) => $t->where('subject_type', $talent->getMorphClass())->where('subject_id', $talent->id))
                ->orWhere(fn (Builder $s) => $s->where('subject_type', (new Shipment)->getMorphClass())->whereIn('subject_id', $shipmentIds)));

        foreach ($subjects->cursor() as $activity) {
            $properties = $activity->properties->toArray();

            foreach (['old', 'attributes'] as $section) {
                foreach (self::PERSONAL_LOG_KEYS as $key) {
                    if (array_key_exists($key, $properties[$section] ?? []) && $properties[$section][$key] !== null) {
                        $properties[$section][$key] = self::MASK;
                    }
                }
            }

            $activity->properties = collect($properties);
            $activity->description = $this->mask($activity->description, $needles);
            $activity->save();
        }

        // Deskripsi log lain yang menyebut nama talent (mis. aksi talent dari portal).
        foreach (array_filter($needles, fn ($n) => mb_strlen($n) >= 3) as $needle) {
            Activity::query()->where('description', 'like', '%'.$needle.'%')->each(function (Activity $activity) use ($needles) {
                $activity->description = $this->mask($activity->description, $needles);
                $activity->save();
            });
        }
    }

    private function scrubNotifications(string $name): void
    {
        if (mb_strlen($name) < 3) {
            return;
        }

        DatabaseNotification::query()->where('data', 'like', '%'.$name.'%')->each(function (DatabaseNotification $notification) use ($name) {
            $data = $notification->data;
            array_walk_recursive($data, function (&$value) use ($name) {
                if (is_string($value)) {
                    $value = str_replace($name, self::MASK, $value);
                }
            });
            $notification->forceFill(['data' => $data])->save();
        });
    }

    /**
     * @param  list<string>  $needles
     */
    private function mask(string $text, array $needles): string
    {
        foreach ($needles as $needle) {
            if ($needle !== '') {
                $text = str_ireplace(['@'.$needle, $needle], self::MASK, $text);
            }
        }

        return $text;
    }
}
