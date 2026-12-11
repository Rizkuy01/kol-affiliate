<?php

namespace App\Console\Commands;

use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Content\Models\Deliverable;
use App\Domain\Notification\Notifications\AppNotification;
use App\Domain\Notification\Notifications\DeliverableDueSoon;
use App\Domain\Notification\Notifications\DeliverableOverdue;
use App\Domain\Notification\Notifications\ShipmentStuck;
use App\Domain\Notification\Support\Notifier;
use App\Domain\Shipment\Models\Shipment;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

/**
 * SCH-01 dan SCH-02: pengingat harian pukul 07.00 WIB. Setiap kondisi dikirim sekali:
 * N-06/N-07 sekali per konten (direset bila deadline diubah), N-08 sekali per periode
 * macet (direset saat status pengiriman berubah).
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

        $this->info("Konten terlambat: {$overdue}, mendekati deadline: {$dueSoon}, pengiriman macet: {$stuck}.");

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
}
