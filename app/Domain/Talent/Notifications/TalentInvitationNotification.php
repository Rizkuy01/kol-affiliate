<?php

namespace App\Domain\Talent\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

/**
 * Email undangan aktivasi akun portal talent (FR-INV-02). Dikirim melalui queue.
 */
class TalentInvitationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        #[\SensitiveParameter] public string $token,
        public string $talentName,
        public Carbon $expiresAt,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $expires = $this->expiresAt->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i').' WIB';

        return (new MailMessage)
            ->subject('Undangan Portal Talent '.config('app.name'))
            ->greeting("Halo {$this->talentName},")
            ->line('Anda diundang untuk menggunakan Portal Talent. Di portal ini Anda dapat memantau kerja sama, pengiriman produk, konten, dan status pembayaran Anda.')
            ->action('Aktifkan Akun', url(route('invitation.show', $this->token, false)))
            ->line("Tautan ini berlaku sampai {$expires} dan hanya dapat dipakai sekali.")
            ->line('Jika Anda tidak merasa bekerja sama dengan kami, abaikan email ini.')
            ->salutation('Salam, '.config('app.name'));
    }
}
