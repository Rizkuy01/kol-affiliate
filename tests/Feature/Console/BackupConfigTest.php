<?php

use App\Domain\Setting\Models\SystemError;
use Illuminate\Console\Scheduling\Event as ScheduledEvent;
use Illuminate\Console\Scheduling\Schedule;
use Spatie\Backup\Events\BackupHasFailed;

function scheduledCommand(string $needle): ?ScheduledEvent
{
    return collect(app(Schedule::class)->events())->first(fn (ScheduledEvent $e) => str_contains((string) $e->command, $needle));
}

it('menjadwalkan backup, pembersihan, dan pemantauan backup (SCH-05/SCH-06)', function () {
    expect(scheduledCommand('backup:run'))->not->toBeNull()
        ->and(scheduledCommand('backup:run')->expression)->toBe('0 2 * * *')
        ->and(scheduledCommand('backup:run')->timezone)->toBe('Asia/Jakarta')
        ->and(scheduledCommand('backup:clean')->expression)->toBe('30 2 * * *')
        ->and(scheduledCommand('backup:monitor'))->not->toBeNull()
        ->and(scheduledCommand('app:hapus-notifikasi-lama')->expression)->toBe('0 3 * * *');
});

it('membackup database dan file unggahan, bukan kode, dan menyimpannya 30 hari', function () {
    expect(config('backup.backup.source.files.include'))->toBe([storage_path('app/private'), storage_path('app/public')])
        ->and(config('backup.backup.destination.disks'))->toBe(['backups'])
        ->and(config('backup.cleanup.default_strategy.keep_all_backups_for_days'))->toBe(30)
        ->and(config('backup.cleanup.default_strategy.keep_daily_backups_for_days'))->toBe(0)
        ->and(config('filesystems.disks.backups.root'))->toBe(storage_path('app/backups'));
});

it('mencatat backup yang gagal ke Pengaturan → Sistem', function () {
    event(new BackupHasFailed(new Exception('pg_dump tidak ditemukan'), 'backups', 'kol-affiliate'));

    expect(SystemError::query()->where('message', 'like', '%Backup gagal di disk backups%pg_dump tidak ditemukan%')->exists())->toBeTrue();
});
