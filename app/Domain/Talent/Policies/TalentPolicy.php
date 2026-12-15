<?php

namespace App\Domain\Talent\Policies;

use App\Domain\Talent\Models\Talent;
use App\Models\User;

/**
 * Akses data talent (SRS Lampiran A). Superadmin tidak mendapat pengecualian:
 * tidak dapat melihat NPWP/rekening (BRL-17).
 */
class TalentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('talents.view');
    }

    public function view(User $user, Talent $talent): bool
    {
        return $user->can('talents.view');
    }

    public function create(User $user): bool
    {
        return $user->can('talents.manage');
    }

    public function update(User $user, Talent $talent): bool
    {
        return $user->can('talents.manage') && ! $talent->trashed() && ! $talent->isAnonymized();
    }

    public function delete(User $user, Talent $talent): bool
    {
        return $user->can('talents.manage') && ! $talent->trashed();
    }

    /**
     * FR-TAL-03: Data Sensitif tampil dan dapat diubah oleh `talents.view_sensitive`.
     */
    public function viewSensitive(User $user, Talent $talent): bool
    {
        return $user->can('talents.view_sensitive');
    }

    public function updateSensitive(User $user, Talent $talent): bool
    {
        return $user->can('talents.view_sensitive') && ! $talent->trashed() && ! $talent->isAnonymized();
    }

    /**
     * FR-INV-01/07: mengundang dan menonaktifkan akun portal.
     */
    public function managePortalAccount(User $user, Talent $talent): bool
    {
        return $user->can('talents.invite') && ! $talent->trashed() && ! $talent->isAnonymized();
    }

    /**
     * FR-PDP-03: hanya pemilik izin `talents.anonymize` (bawaan Superadmin).
     */
    public function anonymize(User $user, Talent $talent): bool
    {
        return $user->can('talents.anonymize') && ! $talent->trashed() && ! $talent->isAnonymized();
    }

    public function viewActivity(User $user, Talent $talent): bool
    {
        return $user->can('activity_log.view');
    }
}
