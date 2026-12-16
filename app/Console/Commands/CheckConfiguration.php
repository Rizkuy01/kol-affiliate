<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Periksa kesiapan server sebelum QA dan go-live (SRS §3.11, §10, NFR-SEC, NFR-MNT-06, NFR-AVL).
 * Hasilnya daftar LOLOS / PERINGATAN / GAGAL; keluar dengan kode 1 bila ada yang GAGAL.
 */
class CheckConfiguration extends Command
{
    public const HEARTBEAT_KEY = 'scheduler:heartbeat';

    protected $signature = 'app:cek-konfigurasi';

    protected $description = 'Periksa konfigurasi server (debug, HTTPS, email, queue, scheduler, log)';

    /** @var list<array{0: string, 1: string, 2: string}> */
    private array $rows = [];

    public function handle(): int
    {
        $local = app()->environment('local');
        // Di lokal, masalah yang hanya penting untuk server cukup menjadi peringatan.
        $serverOnly = $local ? 'warn' : 'fail';

        $this->check('Mode debug mati', ! config('app.debug'), 'APP_DEBUG=true menampilkan detail error ke pengguna.', $serverOnly);
        $this->check('APP_URL memakai HTTPS', Str::startsWith((string) config('app.url'), 'https://'), 'APP_URL='.config('app.url'), $serverOnly);
        $this->check('Cookie sesi hanya lewat HTTPS', (bool) config('session.secure'), 'Set SESSION_SECURE_COOKIE=true.', $serverOnly);
        $this->check('APP_KEY terisi', filled(config('app.key')), 'Jalankan php artisan key:generate.');

        $mailer = (string) config('mail.default');
        $this->check(
            'Email benar-benar dikirim',
            ! in_array($mailer, ['log', 'array'], true),
            "MAIL_MAILER={$mailer}: undangan dan reset password tidak terkirim.",
            $serverOnly,
        );

        $this->check('Queue tidak berjalan sinkron', config('queue.default') !== 'sync', 'QUEUE_CONNECTION=sync memperlambat setiap permintaan.', $serverOnly);
        $this->checkQueueWorker();
        $this->checkScheduler($serverOnly);

        $this->check('Log harian', config('logging.channels.stack.channels') === ['daily'], 'Set LOG_STACK=daily (NFR-MNT-06).', 'warn');
        $this->check('Arsip backup terenkripsi', filled(config('backup.backup.password')), 'Isi BACKUP_ARCHIVE_PASSWORD; backup memuat data pribadi talent.', $serverOnly);
        $this->check(
            'Backup disalin ke luar VPS',
            in_array('backups-offsite', (array) config('backup.backup.destination.disks'), true),
            'Set BACKUP_DISKS=backups,backups-offsite dan BACKUP_S3_* (NFR-AVL-04).',
            'warn',
        );
        $this->check('Database dapat dihubungi', $this->databaseReachable(), 'Periksa DB_* di .env.');
        $this->check(
            'Data demo tidak aktif di production',
            ! (app()->environment('production') && config('app.demo_data')),
            'DEMO_DATA=true di production.',
        );

        $this->table(['Pemeriksaan', 'Hasil', 'Keterangan'], $this->rows);

        $failed = collect($this->rows)->where(1, 'GAGAL')->count();
        $warned = collect($this->rows)->where(1, 'PERINGATAN')->count();
        $this->line("{$failed} gagal, {$warned} peringatan.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function check(string $label, bool $ok, string $hint, string $level = 'fail'): void
    {
        $this->rows[] = [$label, $ok ? 'LOLOS' : ($level === 'fail' ? 'GAGAL' : 'PERINGATAN'), $ok ? '' : $hint];
    }

    private function checkQueueWorker(): void
    {
        if (config('queue.default') !== 'database') {
            return;
        }

        try {
            $oldest = DB::table(config('queue.connections.database.table', 'jobs'))->min('available_at');
        } catch (Throwable) {
            return;
        }

        $stale = $oldest !== null && Carbon::createFromTimestamp((int) $oldest)->lt(now()->subMinutes(10));
        $this->check('Queue worker berjalan', ! $stale, 'Ada job yang menunggu lebih dari 10 menit; jalankan php artisan queue:work (Supervisor).');
    }

    private function checkScheduler(string $level): void
    {
        $beat = Cache::get(self::HEARTBEAT_KEY);
        $ok = $beat !== null && Carbon::parse($beat)->gt(now()->subMinutes(5));
        $this->check('Scheduler berjalan', $ok, 'Tidak ada detak scheduler 5 menit terakhir; pasang cron php artisan schedule:run.', $level);
    }

    private function databaseReachable(): bool
    {
        try {
            DB::connection()->getPdo();

            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
