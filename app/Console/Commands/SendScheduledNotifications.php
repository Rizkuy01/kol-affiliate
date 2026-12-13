<?php

namespace App\Console\Commands;

use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Content\Models\Deliverable;
use App\Domain\Notification\Notifications\AppNotification;
use App\Domain\Notification\Notifications\DeliverableDueSoon;
use App\Domain\Notification\Notifications\DeliverableOverdue;
use App\Domain\Notification\Notifications\PaymentTermsDueSoon;
use App\Domain\Notification\Notifications\PaymentTermsOverdue;
use App\Domain\Notification\Notifications\PaymentTermsReminder;
use App\Domain\Notification\Notifications\ShipmentStuck;
use App\Domain\Notification\Support\Notifier;
use App\Domain\Payment\Models\PaymentTerm;
use App\Domain\Shipment\Models\Shipment;
use App\Domain\User\Enums\Role;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

/**
 * SCH-01 dan SCH-02: pengingat harian pukul 07.00 WIB. Setiap kondisi dikirim sekali:
 * N-06/N-07 sekali per konten (direset bila deadline diubah), N-08 sekali per periode
 * macet (direset saat status pengiriman berubah).
 *
 * Termin pembayaran (N-18/N-19) dikirim sebagai ringkasan per penerima, hanya bila ada
 * termin yang baru masuk kondisi itu. Satu termin masuk pemicu sekali (direset bila jatuh
 * tempo diubah atau tanda dibayar dikoreksi).
 */
class SendScheduledNotifications extends Command
{
    protected $signature = 'app:kirim-pengingat';

    protected $description = 'Kirim notifikasi konten mendekati deadline/terlambat dan pengiriman macet';

    /** Pengingat hanya untuk kerja sama yang sedang berjalan. */
    private const ACTIVE_COLLABORATIONS = [CollaborationStatus::Agreed, CollaborationStatus::InProgress];

    public function handle(Notifier $notifier): int
    {
        $now = CarbonImmutable::now();

        $overdue = $this->remind(
            Deliverable::query()->overdue()->whereNull('overdue_notified_at'),
            fn (Deliverable $d) => new DeliverableOverdue($d),
            fn (Deliverable $d) => [...Notifier::picOrAdmins($d->collaboration), Notifier::talentOf($d->collaboration)],
            // Konten terlambat tidak perlu lagi pengingat "mendekati deadline".
            ['overdue_notified_at' => $now, 'due_soon_notified_at' => $now],
            $notifier,
        );

        $dueSoon = $this->remind(
            Deliverable::query()->dueSoon()->whereNull('due_soon_notified_at'),
            fn (Deliverable $d) => new DeliverableDueSoon($d),
            fn (Deliverable $d) => [...Notifier::picOrAdmins($d->collaboration), Notifier::talentOf($d->collaboration)],
            ['due_soon_notified_at' => $now],
            $notifier,
        );

        $stuck = $this->remind(
            Shipment::query()->stuck()->whereNull('stuck_notified_at'),
            fn (Shipment $s) => new ShipmentStuck($s),
            fn (Shipment $s) => Notifier::picOrAdmins($s->collaboration),
            ['stuck_notified_at' => $now],
            $notifier,
        );

        $termsOverdue = $this->digestTerms(
            PaymentTerm::query()->overdue()->whereNull('overdue_notified_at'),
            fn () => PaymentTerm::query()->overdue(),
            fn (array $summary) => new PaymentTermsOverdue($summary),
            // Termin terlambat tidak perlu lagi pengingat "mendekati jatuh tempo".
            ['overdue_notified_at' => $now, 'due_soon_notified_at' => $now],
            $notifier,
        );

        $termsDueSoon = $this->digestTerms(
            PaymentTerm::query()->dueSoon()->whereNull('due_soon_notified_at'),
            fn () => PaymentTerm::query()->dueSoon(),
            fn (array $summary) => new PaymentTermsDueSoon($summary),
            ['due_soon_notified_at' => $now],
            $notifier,
        );

        $this->info("Konten terlambat: {$overdue}, mendekati deadline: {$dueSoon}, pengiriman macet: {$stuck}, termin terlambat: {$termsOverdue}, termin mendekati jatuh tempo: {$termsDueSoon}.");

        return self::SUCCESS;
    }

    /**
     * @template TModel of Deliverable|Shipment
     *
     * @param  Builder<TModel>  $query
     * @param  callable(TModel): AppNotification  $make
     * @param  callable(TModel): iterable<mixed>  $recipients
     * @param  array<string, mixed>  $flags
     */
    private function remind(Builder $query, callable $make, callable $recipients, array $flags, Notifier $notifier): int
    {
        $count = 0;

        $query
            ->whereHas('collaboration', fn (Builder $q) => $q->whereIn('status', array_map(fn (CollaborationStatus $s) => $s->value, self::ACTIVE_COLLABORATIONS)))
            ->with(['collaboration.pic', 'collaboration.talent.user'])
            ->chunkById(200, function ($models) use ($make, $recipients, $flags, $notifier, &$count) {
                foreach ($models as $model) {
                    $notifier->send($recipients($model), $make($model));
                    $model->forceFill($flags)->saveQuietly();
                    $count++;
                }
            });

        return $count;
    }

    /**
     * Ringkasan termin untuk Finance, Admin pembuat pengajuan, dan PIC kerja sama. Dikirim
     * hanya bila ada termin baru di `$new`; isinya mencakup semua termin dalam kondisi itu
     * pada cakupan penerima (Finance: semua; lainnya: pengajuan yang ia buat atau pegang).
     *
     * @param  Builder<PaymentTerm>  $new
     * @param  callable(): Builder<PaymentTerm>  $current
     * @param  callable(array<string, mixed>): PaymentTermsReminder  $make
     * @param  array<string, mixed>  $flags
     * @return int Jumlah termin baru yang dipicu.
     */
    private function digestTerms(Builder $new, callable $current, callable $make, array $flags, Notifier $notifier): int
    {
        $terms = $new->with('paymentRequest.collaboration:id,pic_user_id')->get(['id', 'payment_request_id']);
        if ($terms->isEmpty()) {
            return 0;
        }

        $finance = Notifier::role(Role::Finance);
        $involvedIds = $terms->flatMap(fn (PaymentTerm $t) => [$t->paymentRequest->created_by, $t->paymentRequest->collaboration?->pic_user_id])
            ->filter()->unique()->diff($finance->pluck('id'));
        $involved = User::query()->whereIn('id', $involvedIds)->where('is_active', true)->get()
            ->filter(fn (User $user) => $user->can('payments.view'));

        foreach ([...$finance->map(fn (User $u) => [$u, true]), ...$involved->map(fn (User $u) => [$u, false])] as [$user, $isFinance]) {
            $summary = $this->summarize($current(), $isFinance ? null : $user);
            if ($summary !== null) {
                $notifier->sendDigest($user, $make([...$summary, 'finance' => $isFinance]));
            }
        }

        PaymentTerm::query()->whereKey($terms->modelKeys())->update($flags);

        return $terms->count();
    }

    /**
     * @param  Builder<PaymentTerm>  $query
     * @return array{count: int, amount: float, reference_no: string, term: string, due_date: string, days: int}|null
     */
    private function summarize(Builder $query, ?User $owner): ?array
    {
        if ($owner) {
            $query->whereHas('paymentRequest', fn (Builder $r) => $r->where(fn (Builder $r) => $r
                ->where('created_by', $owner->id)
                ->orWhereHas('collaboration', fn (Builder $c) => $c->where('pic_user_id', $owner->id))));
        }

        $totals = (clone $query)->toBase()->selectRaw('COUNT(*) as count, SUM(ROUND(amount * 100)) as cents')->first();
        if (! $totals || (int) $totals->count === 0) {
            return null;
        }

        /** @var PaymentTerm $first */
        $first = $query->with('paymentRequest:id,reference_no')->orderBy('due_date')->orderBy('id')->first();

        return [
            'count' => (int) $totals->count,
            'amount' => ((int) $totals->cents) / 100,
            'reference_no' => $first->paymentRequest->reference_no,
            'term' => $first->name,
            'due_date' => $first->due_date->toDateString(),
            'days' => (int) $first->daysToDue(),
        ];
    }
}
