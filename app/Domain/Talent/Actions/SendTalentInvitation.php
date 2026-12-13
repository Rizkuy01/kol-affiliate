<?php

namespace App\Domain\Talent\Actions;

use App\Domain\ActivityLog\ActivityRecorder;
use App\Domain\Talent\Exceptions\TalentInvitationException;
use App\Domain\Talent\Models\Talent;
use App\Domain\Talent\Models\TalentInvitation;
use App\Domain\Talent\Notifications\TalentInvitationNotification;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * FR-INV-01–03: membuat token acak (yang disimpan hanya hash-nya), membatalkan
 * undangan sebelumnya, lalu mengirim email melalui queue.
 */
class SendTalentInvitation
{
    public function __construct(private readonly ActivityRecorder $recorder) {}

    public function handle(Talent $talent, User $sender): TalentInvitation
    {
        if (blank($talent->email)) {
            throw new TalentInvitationException('Isi email talent terlebih dahulu sebelum mengirim undangan.');
        }

        if ($talent->user_id) {
            throw new TalentInvitationException('Talent ini sudah memiliki akun portal.');
        }

        if (User::query()->where('email', $talent->email)->exists()) {
            throw new TalentInvitationException('Email talent sudah dipakai akun lain. Gunakan email yang berbeda.');
        }

        $token = Str::random(64);

        $invitation = DB::transaction(function () use ($talent, $sender, $token) {
            // FR-INV-03: undangan baru membatalkan undangan sebelumnya.
            $talent->invitations()->pending()->update(['revoked_at' => now()]);

            return $talent->invitations()->create([
                'email' => $talent->email,
                'token_hash' => TalentInvitation::hashToken($token),
                'expires_at' => now()->addHours(TalentInvitation::validHours()),
                'sent_by' => $sender->id,
            ]);
        });

        Notification::route('mail', [$invitation->email => $talent->name])
            ->notify(new TalentInvitationNotification($token, $talent->name, $invitation->expires_at));

        $this->recorder->action($talent, 'invitation_sent', 'Undangan portal dikirim', ['email' => $invitation->email]);

        return $invitation;
    }
}
