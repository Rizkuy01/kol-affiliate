<?php

use App\Domain\User\Enums\Role;
use App\Http\Controllers\Internal\Akun\PasswordController;
use App\Http\Controllers\Internal\Akun\ProfileController;
use App\Http\Controllers\Internal\DashboardController;
use App\Http\Controllers\Internal\Pengaturan\UserController;
use Illuminate\Support\Facades\Route;

/*
| Area Internal (SRS §3.3, §6.1): Superadmin, Admin, Finance, Management.
*/

Route::prefix('app')
    ->name('internal.')
    ->middleware(['auth', 'role:'.Role::internalMiddleware()])
    ->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');

        // Profil sendiri dan password
        Route::get('akun', [ProfileController::class, 'edit'])->name('akun.edit');
        Route::patch('akun', [ProfileController::class, 'update'])->name('akun.update');
        Route::get('akun/password', [PasswordController::class, 'edit'])->name('akun.password.edit');
        Route::put('akun/password', [PasswordController::class, 'update'])->name('akun.password.update');

        // Pengaturan (Superadmin)
        Route::prefix('pengaturan')
            ->name('pengaturan.')
            ->middleware('permission:users.manage')
            ->group(function () {
                Route::get('pengguna', [UserController::class, 'index'])->name('pengguna.index');
                Route::get('pengguna/create', [UserController::class, 'create'])->name('pengguna.create');
                Route::post('pengguna', [UserController::class, 'store'])->name('pengguna.store');
                Route::get('pengguna/{user}/edit', [UserController::class, 'edit'])->name('pengguna.edit');
                Route::put('pengguna/{user}', [UserController::class, 'update'])->name('pengguna.update');
                Route::patch('pengguna/{user}/status', [UserController::class, 'toggleActive'])->name('pengguna.status');
                Route::post('pengguna/{user}/tautan-password', [UserController::class, 'sendSetupLink'])
                    ->middleware('throttle:6,1')
                    ->name('pengguna.tautan-password');
            });
    });
