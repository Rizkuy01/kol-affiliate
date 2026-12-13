<?php

namespace App\Domain\Notification\Support;

use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Notification\Notifications\AppNotification;
use App\Domain\Talent\Models\Talent;
use App\Domain\User\Enums\Role;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;

/**
 * Mengirim notifikasi ke penerima sesuai katalog SRS. Pelaku aksi tidak menerima
 * notifikasinya sendiri dan akun nonaktif dilewati.
 */
class Notifier
{
    /**
     * @param  iterable<User|null>|User|null  $recipients
     */
    public function send(iterable|User|null $recipients, AppNotification $notification, ?User $actor = null): void
    {
        $actor ??= Auth::user();
        $users = collect($recipients instanceof User || $recipients === null ? [$recipients] : $recipients)
            ->filter(fn (?User $user) => $user !== null && $user->is_active && $user->id !== $actor?->id)
            ->unique('id')
            ->values();

        if ($users->isNotEmpty()) {
            Notification::send($users, $notification);
        }
    }

    /**
     * Kirim ringkasan ke satu penerima. Bila penerima masih punya notifikasi tak terbaca
     * dengan kode yang sama, notifikasi itu diperbarui dan dinaikkan ke atas, bukan ditambah,
     * sehingga pengingat harian tidak menumpuk menjadi banyak baris.
     */
    public function sendDigest(User $user, AppNotification $notification): void
    {
        if (! $user->is_active) {
            return;
        }

        $existing = $user->unreadNotifications()->where('type', $notification->code())->latest()->first();

        if ($existing) {
            $existing->forceFill(['data' => $notification->toDatabase($user), 'created_at' => now(), 'updated_at' => now()])->save();

            return;
        }

        $user->notify($notification);
    }

    /**
     * PIC kerja sama; bila kosong, semua Admin (keputusan user 2026-12-11, mengikuti aturan N-13).
     *
     * @return Collection<int, User>
     */
    public static function picOrAdmins(Collaboration $collaboration): Collection
    {
        $pic = $collaboration->pic;

        return $pic && $pic->is_active ? collect([$pic]) : self::role(Role::Admin);
    }

    /**
     * Tim yang perlu tahu perubahan data talent (N-13): PIC kerja sama yang masih berjalan
     * (Disepakati/Berjalan); bila tidak ada, semua Admin.
     *
     * @return Collection<int, User>
     */
    public static function talentTeam(Talent $talent): Collection
    {
        $pics = User::query()
            ->where('is_active', true)
            ->whereIn('id', $talent->collaborations()
                ->whereIn('status', [CollaborationStatus::Agreed->value, CollaborationStatus::InProgress->value])
                ->select('pic_user_id'))
            ->get();

        return $pics->isNotEmpty() ? $pics : self::role(Role::Admin);
    }

    /**
     * Akun portal talent pada kerja sama; hanya bila kerja sama sudah terlihat di portal (bukan Draft).
     */
    public static function talentOf(Collaboration $collaboration): ?User
    {
        if ($collaboration->status === CollaborationStatus::Draft) {
            return null;
        }

        $user = $collaboration->talent?->user;

        return $user && $user->hasRole(Role::Talent->value) ? $user : null;
    }

    /**
     * @return Collection<int, User>
     */
    public static function role(Role $role): Collection
    {
        return User::query()->role($role->value)->where('is_active', true)->get();
    }
}
