<?php

namespace App\Domain\Portal\Support;

use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Content\Models\Deliverable;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Shipment\Models\Shipment;
use App\Domain\Talent\Models\Talent;
use Illuminate\Database\Eloquent\Builder;

/**
 * Semua query portal berawal dari sini (FR-PTL-11): hanya data milik talent yang login,
 * dan hanya kerja sama yang sudah keluar dari Draft (FR-PTL-03).
 */
final class PortalScope
{
    /**
     * @return Builder<Collaboration>
     */
    public static function collaborations(Talent $talent): Builder
    {
        return Collaboration::query()
            ->where('talent_id', $talent->id)
            ->where('status', '!=', CollaborationStatus::Draft->value);
    }

    /**
     * @return Builder<Deliverable>
     */
    public static function deliverables(Talent $talent): Builder
    {
        return Deliverable::query()->whereIn('collaboration_id', self::collaborations($talent)->select('id'));
    }

    /**
     * @return Builder<Shipment>
     */
    public static function shipments(Talent $talent): Builder
    {
        return Shipment::query()->whereIn('collaboration_id', self::collaborations($talent)->select('id'));
    }

    /**
     * @return Builder<PaymentRequest>
     */
    public static function paymentRequests(Talent $talent): Builder
    {
        return PaymentRequest::query()->whereIn('collaboration_id', self::collaborations($talent)->select('id'));
    }

    public static function collaboration(Talent $talent, string $ulid): Collaboration
    {
        return self::collaborations($talent)->where('ulid', $ulid)->firstOrFail();
    }

    public static function deliverable(Talent $talent, string $ulid): Deliverable
    {
        return self::deliverables($talent)->where('ulid', $ulid)->firstOrFail();
    }

    public static function shipment(Talent $talent, string $ulid): Shipment
    {
        return self::shipments($talent)->where('ulid', $ulid)->firstOrFail();
    }
}
