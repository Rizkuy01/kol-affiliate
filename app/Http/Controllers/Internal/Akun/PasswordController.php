<?php

namespace App\Http\Controllers\Internal\Akun;

use App\Domain\ActivityLog\ActivityRecorder;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class PasswordController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('internal/akun/password');
    }

    public function update(Request $request, ActivityRecorder $recorder): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed'],
        ]);

        $request->user()->update(['password' => $validated['password']]);
        $recorder->auth('password_changed', 'Password diubah', $request->user(), ['ip' => $request->ip()]);

        return back()->with('success', 'Password berhasil diubah.');
    }
}
