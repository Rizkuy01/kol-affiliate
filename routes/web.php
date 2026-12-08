<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
| Halaman bersama (GuestLayout): /login, /forgot-password, /reset-password.
| Area Internal ada di routes/internal.php (/app), Portal Talent di routes/portal.php (/portal).
*/

Route::get('/', function (Request $request) {
    return $request->user()
        ? redirect($request->user()->homeUrl())
        : redirect()->route('login');
})->name('home');

require __DIR__.'/auth.php';
