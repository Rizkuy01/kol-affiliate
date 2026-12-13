<?php

use App\Domain\User\Enums\Role;
use App\Http\Controllers\Notification\NotificationController;
use App\Http\Controllers\Portal\CollaborationController;
use App\Http\Controllers\Portal\DeliverableController;
use App\Http\Controllers\Portal\HomeController;
use App\Http\Controllers\Portal\PaymentController;
use App\Http\Controllers\Portal\ProfileController;
use App\Http\Controllers\Portal\ShipmentController;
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

        Route::prefix('notifikasi')->name('notifikasi.')->controller(NotificationController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('ringkas', 'summary')->name('ringkas');
            Route::post('dibaca-semua', 'markAllRead')->name('dibaca-semua');
            Route::get('{notification}/buka', 'open')->name('buka');
            Route::post('{notification}/dibaca', 'markRead')->name('dibaca');
        });

        Route::get('kerja-sama', [CollaborationController::class, 'index'])->name('kerja-sama');
        Route::get('kerja-sama/{collaboration}', [CollaborationController::class, 'show'])->name('kerja-sama.show');
        Route::get('konten', [DeliverableController::class, 'index'])->name('konten');
        Route::get('konten/{deliverable}', [DeliverableController::class, 'show'])->name('konten.show');
        Route::post('konten/{deliverable}/draft', [DeliverableController::class, 'submitDraft'])->middleware('throttle:20,1')->name('konten.draft');
        Route::post('konten/{deliverable}/tayang', [DeliverableController::class, 'submitFinal'])->middleware('throttle:20,1')->name('konten.tayang');
        Route::get('pembayaran', [PaymentController::class, 'index'])->name('pembayaran');
        Route::post('pengiriman/{shipment}/konfirmasi', [ShipmentController::class, 'confirm'])
            ->middleware('throttle:20,1')->name('pengiriman.konfirmasi');

        Route::prefix('profil')->name('profil')->controller(ProfileController::class)->group(function () {
            Route::get('/', 'show');
            Route::patch('telepon', 'updatePhone')->name('.telepon');
            Route::put('password', 'updatePassword')->middleware('throttle:6,1')->name('.password');
            Route::post('alamat', 'storeAddress')->name('.alamat.store');
            Route::put('alamat/{address}', 'updateAddress')->whereNumber('address')->name('.alamat.update');
            Route::post('alamat/{address}/utama', 'setPrimaryAddress')->whereNumber('address')->name('.alamat.utama');
            Route::delete('alamat/{address}', 'destroyAddress')->whereNumber('address')->name('.alamat.destroy');
            Route::post('sosmed', 'storeSocialAccount')->name('.sosmed.store');
            Route::put('sosmed/{account}', 'updateSocialAccount')->whereNumber('account')->name('.sosmed.update');
            Route::delete('sosmed/{account}', 'destroySocialAccount')->whereNumber('account')->name('.sosmed.destroy');
        });
    });
