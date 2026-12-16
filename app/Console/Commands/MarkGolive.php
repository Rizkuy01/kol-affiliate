<?php

namespace App\Console\Commands;

use App\Domain\Setting\GoLive;
use Illuminate\Console\Command;

/**
 * SRS §10 butir 8: menandai go-live. Setelah ini app:reset-for-golive tidak bisa
 * dijalankan lagi. Penanda tidak bisa dibatalkan dari aplikasi.
 */
class MarkGolive extends Command
{
    protected $signature = 'app:tandai-golive {--force : Lewati konfirmasi}';

    protected $description = 'Tandai aplikasi sudah go-live; reset data tidak bisa dijalankan lagi';

    public function handle(): int
    {
        if (GoLive::completed()) {
            $this->info('Go-live sudah ditandai sebelumnya.');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm('Tandai go-live? Setelah ini app:reset-for-golive tidak bisa dijalankan lagi.')) {
            $this->warn('Dibatalkan.');

            return self::FAILURE;
        }

        GoLive::markCompleted();
        $this->info('Go-live ditandai. Data asli sekarang terlindung dari reset.');

        return self::SUCCESS;
    }
}
