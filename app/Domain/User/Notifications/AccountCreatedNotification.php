<?php

namespace App\Domain\User\Notifications;

use Illuminate\Notifications\Messages\MailMessage;

/**
 * Email untuk akun internal baru: berisi tautan untuk mengatur password pertama kali.
 * Memakai token reset password standar, sehingga jika kedaluwarsa pengguna cukup
 * memakai "Lupa password?" di halaman login.
 */
class AccountCreatedNotification extends ResetPasswordNotification
{
    public function toMail(object $notifiable): MailMessage
    {
        $expire = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

        return (new MailMessage)
            ->subject('Akun Anda telah dibuat')
            ->greeting('Halo '.$notifiable->name.',')
            ->line('Akun Anda di '.config('app.name').' telah dibuat oleh Superadmin.')
            ->line('Silakan atur password Anda untuk mulai menggunakan aplikasi.')
            ->action('Atur Password', $this->resetUrl($notifiable))
            ->line("Tautan ini berlaku {$expire} menit. Jika kedaluwarsa, gunakan menu \"Lupa password?\" di halaman login.")
            ->salutation('Salam, '.config('app.name'));
    }
}
