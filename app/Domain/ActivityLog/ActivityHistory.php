<?php

namespace App\Domain\ActivityLog;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Activity;

/**
 * Riwayat satu entitas untuk tab Riwayat (FR-LOG-04): terbaru di atas.
 * Log anak (alamat, akun sosial) sudah tercatat dengan subjek induknya.
 */
class ActivityHistory
{
    public const DEFAULT_LIMIT = 100;

    /**
     * @return Collection<int, Activity>
     */
    public function for(Model $subject, int $limit = self::DEFAULT_LIMIT): Collection
    {
        return Activity::query()
            ->whereMorphedTo('subject', $subject)
            ->with('causer')
            ->latest('id')
            ->limit($limit)
            ->get();
    }
}
