<?php

use App\Domain\User\Enums\Role;
use App\Http\Controllers\Portal\HomeController;
use Illuminate\Support\Facades\Route;

/*
| Portal Talent (SRS §3.3, §6.2). Middleware `talent.linked` ditambahkan
| bersama modul Talent, saat tabel talents sudah tersedia.
*/

Route::prefix('portal')
    ->name('portal.')
    ->middleware(['auth', 'role:'.Role::Talent->value])
    ->group(function () {
        Route::get('/', HomeController::class)->name('home');
    });
