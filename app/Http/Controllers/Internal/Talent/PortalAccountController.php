<?php

namespace App\Http\Controllers\Internal\Talent;

use App\Domain\ActivityLog\ActivityRecorder;
use App\Domain\Talent\Actions\SendTalentInvitation;
use App\Domain\Talent\Exceptions\TalentInvitationException;
use App\Domain\Talent\Models\Talent;
use App\Domain\Talent\Models\TalentInvitation;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Undangan dan status akun portal talent (FR-INV-01–03, FR-INV-07).
 */
class PortalAccountController extends Controller
{
    public function invite(Request $request, Talent $talent, SendTalentInvitation $send): RedirectResponse
    {
        Gate::authorize('managePortalAccount', $talent);

        try {
            $invitation = $send->handle($talent, $request->user());
        } catch (TalentInvitationException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Undangan dikirim ke {$invitation->email}. Tautan berlaku ".TalentInvitation::validHours().' jam.');
    }

    /**
     * Talent nonaktif tidak dapat login, tetapi seluruh datanya tetap ada.
     */
    public function toggle(Talent $talent, ActivityRecorder $recorder): RedirectResponse
    {
        Gate::authorize('managePortalAccount', $talent);

        $user = $talent->user;

        if (! $user) {
            return back()->with('error', 'Talent ini belum memiliki akun portal.');
        }

        $user->update(['is_active' => ! $user->is_active]);
        $recorder->action($talent, $user->is_active ? 'portal_enabled' : 'portal_disabled', $user->is_active
            ? 'Akun portal diaktifkan kembali'
            : 'Akun portal dinonaktifkan');

        return back()->with('success', $user->is_active
            ? 'Akun portal diaktifkan kembali.'
            : 'Akun portal dinonaktifkan. Talent tidak dapat login, tetapi datanya tetap tersimpan.');
    }
}
