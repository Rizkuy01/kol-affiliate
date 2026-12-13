<?php

namespace App\Domain\Setting;

use App\Domain\Setting\Models\SystemError;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Ringkasan masalah sistem untuk penanda di header (pemilik `system.jobs.view`).
 */
class SystemAlert
{
    /**
     * @return array{errors: int, failedJobs: int}|null Null bila tidak ada masalah.
     */
    public static function forHeader(): ?array
    {
        try {
            $errors = SystemError::query()->unresolved()->count();
            $failedJobs = DB::connection(config('queue.failed.database'))
                ->table(config('queue.failed.table', 'failed_jobs'))
                ->where('failed_at', '>=', now()->subDay())
                ->count();
        } catch (Throwable) {
            return null;
        }

        return $errors + $failedJobs > 0 ? ['errors' => $errors, 'failedJobs' => $failedJobs] : null;
    }
}
