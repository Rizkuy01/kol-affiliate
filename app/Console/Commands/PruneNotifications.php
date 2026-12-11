<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Notifications\DatabaseNotification;

/** FR-NTF-04: notifikasi lebih dari 90 hari dihapus otomatis. */
class PruneNotifications extends Command
{
    public const RETENTION_DAYS = 90;

    protected $signature = 'app:hapus-notifikasi-lama';

    protected $description = 'Hapus notifikasi yang lebih dari 90 hari';

    public function handle(): int
    {
        $deleted = DatabaseNotification::query()->where('created_at', '<', now()->subDays(self::RETENTION_DAYS))->delete();
        $this->info("{$deleted} notifikasi dihapus.");

        return self::SUCCESS;
    }
}
