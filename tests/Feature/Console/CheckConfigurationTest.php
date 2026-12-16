<?php

use App\Console\Commands\CheckConfiguration;
use Illuminate\Support\Facades\Cache;

function productionReadyConfig(): void
{
    config([
        'app.debug' => false,
        'app.url' => 'https://kol.example.com',
        'session.secure' => true,
        'mail.default' => 'smtp',
        'queue.default' => 'database',
        'logging.channels.stack.channels' => ['daily'],
        'app.demo_data' => false,
        'backup.backup.password' => 'rahasia',
        'backup.backup.destination.disks' => ['backups', 'backups-offsite'],
    ]);
    Cache::put(CheckConfiguration::HEARTBEAT_KEY, now()->toIso8601String());
}

it('lolos bila server siap', function () {
    productionReadyConfig();

    $this->artisan('app:cek-konfigurasi')
        ->expectsOutputToContain('0 gagal, 0 peringatan.')
        ->assertSuccessful();
});

it('gagal di server bila debug menyala dan email hanya ke log', function () {
    productionReadyConfig();
    app()['env'] = 'staging';
    config(['app.debug' => true, 'mail.default' => 'log']);

    $this->artisan('app:cek-konfigurasi')
        ->expectsOutputToContain('2 gagal')
        ->assertFailed();
});

it('hanya memberi peringatan di lokal', function () {
    productionReadyConfig();
    app()['env'] = 'local';
    config(['app.debug' => true, 'app.url' => 'http://localhost', 'mail.default' => 'log']);

    $this->artisan('app:cek-konfigurasi')
        ->expectsOutputToContain('0 gagal')
        ->assertSuccessful();
});

it('menandai scheduler yang tidak berdetak', function () {
    productionReadyConfig();
    app()['env'] = 'production';
    Cache::forget(CheckConfiguration::HEARTBEAT_KEY);

    $this->artisan('app:cek-konfigurasi')
        ->expectsOutputToContain('Scheduler berjalan')
        ->expectsOutputToContain('1 gagal')
        ->assertFailed();
});

it('menolak data demo di production', function () {
    productionReadyConfig();
    app()['env'] = 'production';
    config(['app.demo_data' => true]);

    $this->artisan('app:cek-konfigurasi')->assertFailed();
});

it('mendaftarkan detak scheduler', function () {
    $this->artisan('schedule:list')->expectsOutputToContain('detak-scheduler');
});
