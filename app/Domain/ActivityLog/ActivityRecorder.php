<?php

namespace App\Domain\ActivityLog;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Contracts\Activity;

/**
 * Pencatatan manual untuk hal yang tidak terdeteksi dari event model:
 * perubahan role, relasi banyak-ke-banyak, login/logout, dan tindakan
 * administratif (FR-LOG-01).
 */
class ActivityRecorder
{
    public const LOG_DATA = 'data';

    public const LOG_AUTH = 'auth';

    public const LOG_EXPORT = 'export';

    /**
     * Mencatat perubahan nilai pada sebuah entitas.
     *
     * @param  array<string, mixed>  $attributes  Nilai baru.
     * @param  array<string, mixed>  $old  Nilai lama.
     * @param  class-string|null  $model  Kelas pemilik label atribut; bawaan kelas subjek.
     */
    public function changes(
        Model $subject,
        string $description,
        array $attributes,
        array $old = [],
        string $event = 'updated',
        ?string $model = null,
    ): ?Activity {
        $properties = ['model' => $model ?? $subject::class, 'attributes' => $attributes];

        if ($old !== []) {
            $properties['old'] = $old;
        }

        return activity(self::LOG_DATA)
            ->performedOn($subject)
            ->event($event)
            ->withProperties($properties)
            ->log($description);
    }

    /**
     * Mencatat tindakan tanpa perubahan nilai, mis. "Tautan atur password dikirim".
     *
     * @param  array<string, mixed>  $context  Keterangan tambahan yang ikut ditampilkan.
     */
    public function action(Model $subject, string $event, string $description, array $context = [], ?Model $causer = null): ?Activity
    {
        $logger = activity(self::LOG_DATA)
            ->performedOn($subject)
            ->event($event)
            ->withProperties(['model' => $subject::class] + ($context === [] ? [] : ['context' => $context]));

        // Bawaan: pengguna yang sedang login. Diisi eksplisit untuk tamu, mis. aktivasi undangan.
        if ($causer) {
            $logger->causedBy($causer);
        }

        return $logger->log($description);
    }

    /**
     * Mencatat export data (FR-DAT-06): siapa, jenis data, filter, dan jumlah baris.
     *
     * @param  array<string, string>  $filters
     */
    public function export(string $type, string $format, array $filters, int $rows): ?Activity
    {
        return activity(self::LOG_EXPORT)
            ->event('exported')
            ->withProperties(['type' => $type, 'format' => $format, 'filters' => $filters, 'rows' => $rows])
            ->log("Export {$type}");
    }

    /**
     * Mencatat kejadian autentikasi. Pelaku diisi eksplisit karena saat logout
     * dan gagal login, sesi tidak memiliki pengguna yang sedang login.
     *
     * @param  array<string, mixed>  $context
     */
    public function auth(string $event, string $description, ?Authenticatable $user, array $context = []): ?Activity
    {
        $logger = activity(self::LOG_AUTH)
            ->event($event)
            ->withProperties(['context' => $context]);

        if ($user instanceof Model) {
            $logger->performedOn($user)->causedBy($user);
        } else {
            $logger->causedByAnonymous();
        }

        return $logger->log($description);
    }
}
