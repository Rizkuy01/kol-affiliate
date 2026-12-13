<?php

namespace App\Http\Controllers\Internal\Akun;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Profil sendiri (`/app/akun`). Email dan role dikelola Superadmin, sehingga
 * pengguna hanya dapat mengubah nama.
 */
class ProfileController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('internal/akun/profil');
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $request->user()->update($validated);

        return to_route('internal.akun.edit')->with('success', 'Profil berhasil disimpan.');
    }
}
