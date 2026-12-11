<?php

namespace App\Domain\Notification\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;

/**
 * Dasar notifikasi aplikasi (FR-NTF-01): hanya channel database di V1.0; email untuk
 * notifikasi operasional berada di luar cakupan. Kolom `type` berisi kode katalog
 * (N-01 dst.) agar frontend dapat memilih ikon tanpa bergantung pada nama kelas.
 *
 * Penerima bisa internal atau talent; tautan dibedakan lewat url().
 */
abstract class AppNotification extends Notification
{
    /** Kode katalog notifikasi, mis. "N-01". */
    abstract public function code(): string;

    abstract protected function title(User $notifiable): string;

    abstract protected function body(User $notifiable): string;

    /** Path relatif halaman terkait; null bila tidak ada halaman yang relevan. */
    abstract protected function url(User $notifiable): ?string;

    /**
     * @return list<string>
     */
    public function via(User $notifiable): array
    {
        return ['database'];
    }

    public function databaseType(User $notifiable): string
    {
        return $this->code();
    }

    /**
     * @return array{title: string, body: string, url: string|null}
     */
    public function toDatabase(User $notifiable): array
    {
        return [
            'title' => $this->title($notifiable),
            'body' => $this->body($notifiable),
            'url' => $this->url($notifiable),
        ];
    }

    protected static function isTalent(User $user): bool
    {
        return $user->hasRole('talent');
    }

    protected static function path(string $name, mixed $parameters = []): string
    {
        return route($name, $parameters, false);
    }
}
