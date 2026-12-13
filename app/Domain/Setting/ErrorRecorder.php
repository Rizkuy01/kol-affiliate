<?php

namespace App\Domain\Setting;

use App\Domain\Setting\Models\SystemError;
use App\Domain\Setting\Notifications\SystemErrorOccurred;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Throwable;

/**
 * Mencatat error aplikasi ke `system_errors` (dipanggil dari exception handler) dan
 * memberi tahu pemantau sistem saat error baru muncul atau muncul lagi setelah ditandai selesai.
 *
 * Kegagalan mencatat (mis. database mati) diabaikan: pencatatan tidak boleh menimbulkan error baru.
 */
class ErrorRecorder
{
    private const TRACE_LIMIT = 12000;

    /** Sedang di dalam job antrean: error dicatat, peringatan diserahkan ke peringatan job gagal (N-17). */
    public static bool $inQueueJob = false;

    private static bool $recording = false;

    public static function fingerprint(Throwable $e): string
    {
        return sha1($e::class.'|'.$e->getFile().'|'.$e->getLine());
    }

    public static function reference(Throwable $e): string
    {
        return SystemError::referenceFor(self::fingerprint($e));
    }

    public function record(Throwable $e): void
    {
        if (self::$recording) {
            return;
        }

        self::$recording = true;

        try {
            $this->store($e);
        } catch (Throwable) {
            // Database tidak tersedia atau tabel belum dimigrasi: cukup log bawaan Laravel.
        } finally {
            self::$recording = false;
        }
    }

    private function store(Throwable $e): void
    {
        $now = now();
        // Request HTTP nyata memiliki route; perintah artisan dan job hanya punya request kosong.
        $request = app()->bound('request') && request()->route() !== null ? request() : null;
        $context = [
            'exception' => $e::class,
            'message' => Str::limit($e->getMessage() ?: '(tanpa pesan)', 2000),
            'file' => Str::limit(str_replace(base_path().DIRECTORY_SEPARATOR, '', $e->getFile()), 250),
            'line' => $e->getLine(),
            'method' => $request?->method(),
            'url' => $request ? Str::limit($request->fullUrl(), 2000) : (self::$inQueueJob ? 'job antrean' : 'artisan '.implode(' ', array_slice($_SERVER['argv'] ?? [], 1, 2))),
            'user_id' => Auth::id(),
            'trace' => Str::limit($e->getTraceAsString(), self::TRACE_LIMIT, "\n…"),
            'last_seen_at' => $now,
        ];

        $error = SystemError::query()->where('fingerprint', self::fingerprint($e))->first();

        if ($error) {
            $reopened = $error->resolved_at !== null;
            $error->fill($context + ['resolved_at' => null, 'resolved_by' => null]);
            $error->occurrences++;
            $error->save();
            $notify = $reopened;
        } else {
            $error = SystemError::query()->create($context + ['fingerprint' => self::fingerprint($e), 'first_seen_at' => $now]);
            $notify = true;
        }

        if ($notify && ! self::$inQueueJob) {
            Notification::send(self::monitors(), new SystemErrorOccurred($error));
        }
    }

    /**
     * Pengguna aktif yang memantau sistem (`system.jobs.view`).
     *
     * @return Collection<int, User>
     */
    public static function monitors(): Collection
    {
        return User::permission('system.jobs.view')->where('is_active', true)->get();
    }
}
