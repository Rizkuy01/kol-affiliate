<?php

namespace App\Domain\Setting;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Status antrean dan daftar job gagal untuk Pengaturan → Sistem (FR-SET-04).
 * Hanya membaca; job gagal dicoba ulang oleh developer (SRS §2.6) dan dipangkas
 * otomatis setelah 30 hari (SCH-08).
 */
class QueueMonitor
{
    /** Job tertua yang menunggu lebih lama dari ini menandakan worker kemungkinan tidak berjalan. */
    public const STALE_MINUTES = 10;

    /** Batas panjang teks error yang dikirim ke halaman. */
    private const EXCEPTION_LIMIT = 12000;

    /**
     * @return array{driver: string, pending: int|null, oldestPendingMinutes: int|null, stale: bool, failed: int, failedLastWeek: int}
     */
    public function summary(): array
    {
        $driver = (string) config('queue.default');
        $pending = null;
        $oldestMinutes = null;

        if (config("queue.connections.{$driver}.driver") === 'database') {
            $jobs = DB::connection(config("queue.connections.{$driver}.connection"))
                ->table(config("queue.connections.{$driver}.table", 'jobs'));

            $pending = (clone $jobs)->count();
            $oldest = (clone $jobs)->whereNull('reserved_at')->min('available_at');

            if ($oldest !== null) {
                $oldestMinutes = (int) max(0, CarbonImmutable::createFromTimestamp((int) $oldest)->diffInMinutes(CarbonImmutable::now()));
            }
        }

        return [
            'driver' => $driver,
            'pending' => $pending,
            'oldestPendingMinutes' => $oldestMinutes,
            'stale' => $oldestMinutes !== null && $oldestMinutes > self::STALE_MINUTES,
            'failed' => $this->failedQuery()->count(),
            'failedLastWeek' => $this->failedQuery()->where('failed_at', '>=', CarbonImmutable::now()->subDays(7))->count(),
        ];
    }

    /**
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function failed(int $perPage): LengthAwarePaginator
    {
        return $this->failedQuery()
            ->select(['id', 'uuid', 'connection', 'queue', 'payload', 'exception', 'failed_at'])
            ->orderByDesc('failed_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (object $job) => $this->present($job));
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(string $uuid): ?array
    {
        $job = $this->failedQuery()->where('uuid', $uuid)->first();

        return $job ? $this->present($job, withException: true) : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function present(object $job, bool $withException = false): array
    {
        $payload = json_decode((string) $job->payload, true);
        $name = is_array($payload) && is_string($payload['displayName'] ?? null) ? $payload['displayName'] : 'Job tidak dikenal';
        $exception = (string) $job->exception;

        return [
            'uuid' => $job->uuid,
            'name' => class_basename($name),
            'class' => $name,
            'queue' => $job->queue,
            'connection' => $job->connection,
            'error' => Str::limit(Str::before($exception, "\n"), 300),
            'exception' => $withException ? Str::limit($exception, self::EXCEPTION_LIMIT, "\n…") : null,
            'failed_at' => CarbonImmutable::parse($job->failed_at)->toIso8601String(),
        ];
    }

    private function failedQuery(): Builder
    {
        return DB::connection(config('queue.failed.database'))->table(config('queue.failed.table', 'failed_jobs'));
    }
}
