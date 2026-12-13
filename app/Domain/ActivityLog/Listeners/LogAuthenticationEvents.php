<?php

namespace App\Domain\ActivityLog\Listeners;

use App\Domain\ActivityLog\ActivityRecorder;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Str;

/**
 * Login, logout, gagal login, dan reset password dicatat ke log `auth` (FR-LOG-01).
 * Password tidak pernah ikut dicatat; untuk gagal login hanya email dan IP.
 */
class LogAuthenticationEvents
{
    public function __construct(private readonly ActivityRecorder $recorder) {}

    public function handleLogin(Login $event): void
    {
        $this->recorder->auth('login', $event->remember ? 'Login (ingat saya)' : 'Login', $event->user, $this->context());
    }

    public function handleLogout(Logout $event): void
    {
        if ($event->user) {
            $this->recorder->auth('logout', 'Logout', $event->user, $this->context());
        }
    }

    public function handleFailed(Failed $event): void
    {
        $email = $event->credentials['email'] ?? null;

        $this->recorder->auth('login_failed', 'Login gagal', $event->user, $this->context() + [
            'email' => is_string($email) ? Str::lower(trim($email)) : null,
        ]);
    }

    public function handlePasswordReset(PasswordReset $event): void
    {
        $this->recorder->auth('password_reset', 'Password diatur ulang melalui email', $event->user, $this->context());
    }

    /**
     * @return array<string, string>
     */
    public function subscribe(Dispatcher $events): array
    {
        return [
            Login::class => 'handleLogin',
            Logout::class => 'handleLogout',
            Failed::class => 'handleFailed',
            PasswordReset::class => 'handlePasswordReset',
        ];
    }

    /**
     * Subscriber dibuat sekali saat boot, jadi request diambil saat event terjadi.
     *
     * @return array<string, string|null>
     */
    private function context(): array
    {
        return ['ip' => request()->ip()];
    }
}
