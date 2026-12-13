<?php

namespace App\Domain\Talent\Actions;

use App\Domain\ActivityLog\ActivityRecorder;
use App\Domain\Talent\Exceptions\TalentInvitationException;
use App\Domain\Talent\Models\Talent;
use App\Domain\Talent\Models\TalentInvitation;
use App\Domain\User\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * FR-INV-05: membuat user Talent, menautkannya ke talent, mencatat persetujuan
 * privasi (FR-PDP-02), dan menandai undangan terpakai. Login dilakukan controller.
 */
class AcceptTalentInvitation
{
    public function __construct(private readonly ActivityRecorder $recorder) {}

    public function handle(TalentInvitation $invitation, #[\SensitiveParameter] string $password): User
    {
        return DB::transaction(function () use ($invitation, $password) {
            // Kunci baris agar satu tautan tidak dapat dipakai dua kali secara bersamaan.
            $invitation = TalentInvitation::query()->lockForUpdate()->findOrFail($invitation->id);
            $talent = Talent::query()->lockForUpdate()->find($invitation->talent_id);

            if (! $invitation->isUsable() || ! $talent || $talent->user_id) {
                throw new TalentInvitationException('Tautan undangan ini sudah tidak berlaku.');
            }

            if (User::query()->where('email', $invitation->email)->exists()) {
                throw new TalentInvitationException('Email ini sudah terdaftar. Silakan login atau hubungi admin.');
            }

            $user = User::create([
                'name' => $talent->name,
                'email' => $invitation->email,
                'password' => $password,
                'is_active' => true,
            ]);
            $user->forceFill(['privacy_accepted_at' => now()])->save();
            $user->syncRoles([Role::Talent->value]);

            $talent->user()->associate($user)->save();
            $invitation->forceFill(['accepted_at' => now()])->save();

            $this->recorder->action($talent, 'portal_activated', 'Akun portal diaktifkan oleh talent', causer: $user);

            return $user;
        });
    }
}
