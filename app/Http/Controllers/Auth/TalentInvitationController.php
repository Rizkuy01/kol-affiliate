<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Talent\Actions\AcceptTalentInvitation;
use App\Domain\Talent\Exceptions\TalentInvitationException;
use App\Domain\Talent\Models\TalentInvitation;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman aktivasi akun portal dari tautan undangan (FR-INV-04–06).
 */
class TalentInvitationController extends Controller
{
    public function show(string $token): Response
    {
        $invitation = $this->find($token);

        if ($reason = $this->invalidReason($invitation)) {
            return Inertia::render('auth/invitation-invalid', ['reason' => $reason]);
        }

        return Inertia::render('auth/accept-invitation', [
            'token' => $token,
            'name' => $invitation->talent->name,
            'email' => $invitation->email,
        ]);
    }

    public function store(Request $request, string $token, AcceptTalentInvitation $accept): RedirectResponse|Response
    {
        $invitation = $this->find($token);

        if ($reason = $this->invalidReason($invitation)) {
            return Inertia::render('auth/invitation-invalid', ['reason' => $reason]);
        }

        $validated = $request->validate([
            'password' => ['required', 'confirmed', Password::defaults()],
            'privacy' => ['accepted'],
        ], [
            'privacy.accepted' => 'Anda perlu menyetujui Pemberitahuan Privasi untuk melanjutkan.',
        ]);

        try {
            $user = $accept->handle($invitation, $validated['password']);
        } catch (TalentInvitationException $e) {
            return back()->with('error', $e->getMessage());
        }

        Auth::login($user);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->route('portal.home')->with('success', 'Akun Anda aktif. Selamat datang di Portal Talent.');
    }

    private function find(string $token): ?TalentInvitation
    {
        return TalentInvitation::query()
            ->with('talent')
            ->where('token_hash', TalentInvitation::hashToken($token))
            ->first();
    }

    /**
     * FR-INV-06: pesan jelas per kondisi, tanpa menyebut apakah email terdaftar.
     */
    private function invalidReason(?TalentInvitation $invitation): ?string
    {
        return match (true) {
            ! $invitation, ! $invitation->talent => 'invalid',
            (bool) $invitation->accepted_at, (bool) $invitation->talent->user_id => 'used',
            (bool) $invitation->revoked_at => 'revoked',
            $invitation->isExpired() => 'expired',
            default => null,
        };
    }
}
