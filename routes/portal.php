<?php

use App\Domain\User\Enums\Role;
use App\Http\Controllers\ComingSoonController;
use App\Http\Controllers\Notification\NotificationController;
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

        // Menu yang modulnya belum dibuat (SRS §6.2).
        Route::prefix('notifikasi')->name('notifikasi.')->controller(NotificationController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('ringkas', 'summary')->name('ringkas');
            Route::post('dibaca-semua', 'markAllRead')->name('dibaca-semua');
            Route::get('{notification}/buka', 'open')->name('buka');
            Route::post('{notification}/dibaca', 'markRead')->name('dibaca');
        });

        foreach (['kerja-sama', 'konten', 'pembayaran', 'profil'] as $page) {
            Route::get($page, ComingSoonController::class)->defaults('page', "portal.{$page}")->name($page);
        }
    });
