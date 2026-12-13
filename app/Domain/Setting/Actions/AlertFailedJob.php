<?php

namespace App\Domain\Setting\Actions;

use App\Domain\Setting\ErrorRecorder;
use App\Domain\Setting\Notifications\QueueJobFailed;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Throwable;

/**
 * Memberi tahu pemantau sistem saat job antrean gagal permanen (N-17).
 * Satu jenis job paling banyak sekali per jam, agar gangguan SMTP tidak membanjiri lonceng.
 */
class AlertFailedJob
{
    public const THROTTLE_SECONDS = 3600;

    public function handle(JobFailed $event): void
    {
        try {
            $job = $event->job->resolveName();

            if (! Cache::add('failed-job-alert:'.sha1($job), true, self::THROTTLE_SECONDS)) {
                return;
            }

            Notification::send(ErrorRecorder::monitors(), new QueueJobFailed(
                (string) $event->job->uuid(),
                $job,
                Str::before($event->exception->getMessage(), "\n") ?: $event->exception::class,
            ));
        } catch (Throwable) {
            // Peringatan tidak boleh membuat penanganan job gagal ikut gagal.
        }
    }
}
