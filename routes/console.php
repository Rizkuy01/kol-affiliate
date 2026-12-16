<?php

use App\Console\Commands\CheckConfiguration;
use App\Domain\Setting\Models\SystemError;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Detak scheduler, dibaca app:cek-konfigurasi untuk memastikan cron berjalan.
Schedule::call(fn () => Cache::put(CheckConfiguration::HEARTBEAT_KEY, now()->toIso8601String(), now()->addHour()))
    ->everyMinute()
    ->name('detak-scheduler');

// SCH-01/SCH-02: pengingat deadline konten dan pengiriman macet (N-06, N-07, N-08).
Schedule::command('app:kirim-pengingat')->dailyAt('07:00')->timezone('Asia/Jakarta')->withoutOverlapping();
// Data demo bergerak sendiri setiap pagi di server QA (hanya bila DEMO_MODE=true).
Schedule::command('app:demo-tick')->dailyAt('06:30')->timezone('Asia/Jakarta')->when(fn () => (bool) config('app.demo_mode'));
// SCH-05/SCH-06: backup database dan file unggahan, lalu hapus yang lebih dari 30 hari.
Schedule::command('backup:run')->dailyAt('02:00')->timezone('Asia/Jakarta')->withoutOverlapping()->name('backup');
Schedule::command('backup:clean')->dailyAt('02:30')->timezone('Asia/Jakarta')->name('bersihkan-backup');
Schedule::command('backup:monitor')->dailyAt('07:15')->timezone('Asia/Jakarta')->name('pantau-backup');
// SCH-04 / FR-NTF-04: retensi notifikasi 90 hari.
Schedule::command('app:hapus-notifikasi-lama')->dailyAt('03:00')->timezone('Asia/Jakarta');
// SCH-08: pangkas job gagal yang lebih dari 30 hari.
Schedule::command('queue:prune-failed', ['--hours' => 720])->weeklyOn(0, '03:00')->timezone('Asia/Jakarta');
// Error aplikasi: pangkas yang sudah selesai > 30 hari atau tidak muncul lagi > 90 hari.
Schedule::command('model:prune', ['--model' => [SystemError::class]])->weeklyOn(0, '03:15')->timezone('Asia/Jakarta');
