<?php

namespace App\Domain\User\Actions;

use App\Domain\ActivityLog\ActivityRecorder;
use App\Domain\User\Enums\Role;
use App\Domain\User\Notifications\AccountCreatedNotification;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Superadmin membuat akun internal (FR-AUTH-07). Password awal acak dan tidak
 * diketahui siapa pun; pengguna mengatur password sendiri melalui email.
 */
class CreateInternalUser
{
    public function __construct(private readonly ActivityRecorder $recorder) {}

    public function handle(string $name, string $email, Role $role): User
    {
        if (! $role->isInternal()) {
            throw new InvalidArgumentException('Akun talent dibuat melalui undangan, bukan dari menu pengguna.');
        }

        $user = DB::transaction(function () use ($name, $email, $role) {
            // Role diberikan setelah user tersimpan, jadi log otomatis diganti satu
            // entri manual yang sudah memuat role.
            $user = activity()->withoutLogs(fn () => User::create([
                'name' => $name,
                'email' => $email,
                'password' => Str::password(40),
                'is_active' => true,
            ]));

            $user->syncRoles([$role->value]);

            $this->recorder->changes($user, 'Pengguna ditambahkan', [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $role->value,
                'is_active' => true,
            ], event: 'created');

            return $user;
        });

        $this->sendSetupLink($user);

        return $user;
    }

    public function sendSetupLink(User $user): void
    {
        $user->notify(new AccountCreatedNotification(Password::broker()->createToken($user)));
    }
}
