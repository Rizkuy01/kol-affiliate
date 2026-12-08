<?php

use App\Domain\User\Enums\Role;
use App\Http\Controllers\Portal\HomeController;
use Illuminate\Support\Facades\Route;

/*
| Portal Talent (SRS §3.3, §6.2). `talent.linked` memastikan akun tertaut ke
| data talent; data portal selalu dibatasi pada talent tersebut (FR-PTL-11).
*/

Route::prefix('portal')
    ->name('portal.')
    ->middleware(['auth', 'role:'.Role::Talent->value, 'talent.linked'])
    ->group(function () {
        Route::get('/', HomeController::class)->name('home');
    });
