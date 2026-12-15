<?php

use App\Domain\MasterData\Enums\MasterDataType;
use App\Domain\User\Enums\Role;
use App\Http\Controllers\Internal\Akun\PasswordController;
use App\Http\Controllers\Internal\Akun\ProfileController;
use App\Http\Controllers\Internal\Campaign\CampaignController;
use App\Http\Controllers\Internal\Collaboration\AllocationController;
use App\Http\Controllers\Internal\Collaboration\CollaborationController;
use App\Http\Controllers\Internal\Collaboration\DocumentController;
use App\Http\Controllers\Internal\Content\DeliverableController;
use App\Http\Controllers\Internal\DashboardController;
use App\Http\Controllers\Internal\GlobalSearchController;
use App\Http\Controllers\Internal\Payment\PaymentRequestController;
use App\Http\Controllers\Internal\Payment\PaymentTermController;
use App\Http\Controllers\Internal\Pengaturan\MasterDataController;
use App\Http\Controllers\Internal\Pengaturan\RolePermissionController;
use App\Http\Controllers\Internal\Pengaturan\SystemController;
use App\Http\Controllers\Internal\Pengaturan\UserController;
use App\Http\Controllers\Internal\Product\AllocationReportController;
use App\Http\Controllers\Internal\Product\ProductController;
use App\Http\Controllers\Internal\Product\ProductImageController;
use App\Http\Controllers\Internal\Report\ReportController;
use App\Http\Controllers\Internal\Shipment\ShipmentController;
use App\Http\Controllers\Internal\Talent\PortalAccountController;
use App\Http\Controllers\Internal\Talent\SensitiveDataController;
use App\Http\Controllers\Internal\Talent\TalentController;
use App\Http\Controllers\Notification\NotificationController;
use Illuminate\Support\Facades\Route;

/*
| Area Internal (SRS §3.3, §6.1): Superadmin, Admin, Finance, Management.
*/

Route::prefix('app')
    ->name('internal.')
    ->middleware(['auth', 'role:'.Role::internalMiddleware()])
    ->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');
        // FR-DAT-01: pencarian global di header.
        Route::get('cari', GlobalSearchController::class)->middleware('throttle:120,1')->name('cari');

        // Profil sendiri dan password
        Route::get('akun', [ProfileController::class, 'edit'])->name('akun.edit');
        Route::patch('akun', [ProfileController::class, 'update'])->name('akun.update');
        Route::get('akun/password', [PasswordController::class, 'edit'])->name('akun.password.edit');
        Route::put('akun/password', [PasswordController::class, 'update'])->name('akun.password.update');

        // Talent (FR-TAL, FR-INV). Otorisasi rinci di TalentPolicy.
        Route::prefix('talent')->name('talent.')->group(function () {
            Route::get('/', [TalentController::class, 'index'])->name('index');
            Route::get('export', [TalentController::class, 'export'])->middleware(['permission:export.data', 'throttle:20,1'])->name('export');
            Route::get('create', [TalentController::class, 'create'])->name('create');
            Route::post('/', [TalentController::class, 'store'])->name('store');
            Route::get('cari', [TalentController::class, 'lookup'])->name('lookup');
            Route::post('cepat', [TalentController::class, 'quickStore'])->middleware('throttle:30,1')->name('quick-store');
            Route::get('{talent}', [TalentController::class, 'show'])->name('show');
            Route::get('{talent}/edit', [TalentController::class, 'edit'])->name('edit');
            Route::put('{talent}', [TalentController::class, 'update'])->name('update');
            Route::delete('{talent}', [TalentController::class, 'destroy'])->name('destroy');
            Route::post('{talent}/anonimkan', [TalentController::class, 'anonymize'])->middleware('throttle:10,1')->name('anonimkan');

            Route::post('{talent}/data-sensitif', [SensitiveDataController::class, 'update'])->name('sensitif.update');
            Route::get('{talent}/dokumen/{attachment}', [SensitiveDataController::class, 'download'])->name('dokumen');

            Route::post('{talent}/undangan', [PortalAccountController::class, 'invite'])
                ->middleware('throttle:6,1')
                ->name('undangan');
            Route::patch('{talent}/akun-portal/status', [PortalAccountController::class, 'toggle'])->name('akun-portal.status');
        });

        // Kerja sama / collaboration (FR-COL). Otorisasi rinci di CollaborationPolicy.
        Route::prefix('collaboration')->name('collaboration.')->group(function () {
            Route::get('/', [CollaborationController::class, 'index'])->name('index');
            Route::get('export', [CollaborationController::class, 'export'])->middleware(['permission:export.data', 'throttle:20,1'])->name('export');
            Route::get('create', [CollaborationController::class, 'create'])->name('create');
            Route::post('/', [CollaborationController::class, 'store'])->name('store');
            Route::get('{collaboration}', [CollaborationController::class, 'show'])->name('show');
            Route::get('{collaboration}/edit', [CollaborationController::class, 'edit'])->name('edit');
            Route::put('{collaboration}', [CollaborationController::class, 'update'])->name('update');
            Route::patch('{collaboration}/status', [CollaborationController::class, 'changeStatus'])->name('status');
            Route::delete('{collaboration}', [CollaborationController::class, 'destroy'])->name('destroy');

            Route::post('{collaboration}/dokumen', [DocumentController::class, 'store'])->middleware('throttle:30,1')->name('dokumen.store');
            Route::get('{collaboration}/dokumen/{attachment}', [DocumentController::class, 'download'])->name('dokumen.download');
            Route::delete('{collaboration}/dokumen/{attachment}', [DocumentController::class, 'destroy'])->name('dokumen.destroy');

            // Tab Produk (FR-PRD-02..04)
            Route::post('{collaboration}/produk', [AllocationController::class, 'store'])->name('produk.store');
            Route::put('{collaboration}/produk/{allocation}', [AllocationController::class, 'update'])->name('produk.update');
            Route::delete('{collaboration}/produk/{allocation}', [AllocationController::class, 'destroy'])->name('produk.destroy');

            // Tab Pengiriman (FR-SHP-01)
            Route::post('{collaboration}/pengiriman', [ShipmentController::class, 'store'])->name('pengiriman.store');

            // Tab Konten (FR-CNT-01)
            Route::post('{collaboration}/konten', [DeliverableController::class, 'store'])->name('konten.store');
            Route::post('{collaboration}/pembayaran', [PaymentRequestController::class, 'store'])->middleware('throttle:30,1')->name('pembayaran.store');
        });

        // Pengiriman (FR-SHP). Otorisasi rinci di ShipmentPolicy.
        Route::prefix('pengiriman')->name('pengiriman.')->group(function () {
            Route::get('/', [ShipmentController::class, 'index'])->name('index');
            Route::get('export', [ShipmentController::class, 'export'])->middleware(['permission:export.data', 'throttle:20,1'])->name('export');
            Route::post('status-massal', [ShipmentController::class, 'bulkChangeStatus'])->middleware('throttle:30,1')->name('status-massal');
            Route::get('{shipment}', [ShipmentController::class, 'show'])->name('show');
            Route::put('{shipment}', [ShipmentController::class, 'update'])->name('update');
            Route::post('{shipment}/status', [ShipmentController::class, 'changeStatus'])->middleware('throttle:60,1')->name('status');
            Route::post('{shipment}/catatan', [ShipmentController::class, 'storeNote'])->name('catatan.store');
            Route::post('{shipment}/bukti', [ShipmentController::class, 'storeProof'])->middleware('throttle:30,1')->name('bukti.store');
            Route::get('{shipment}/bukti/{attachment}', [ShipmentController::class, 'downloadProof'])->name('bukti.download');
            Route::delete('{shipment}/bukti/{attachment}', [ShipmentController::class, 'destroyProof'])->name('bukti.destroy');
            Route::post('{shipment}/konfirmasi/{confirmation}/verifikasi', [ShipmentController::class, 'verifyConfirmation'])->name('konfirmasi.verifikasi');
            Route::post('{shipment}/konfirmasi/{confirmation}/tolak', [ShipmentController::class, 'rejectConfirmation'])->name('konfirmasi.tolak');
        });

        // Konten (FR-CNT). Otorisasi rinci di DeliverablePolicy.
        Route::prefix('konten')->name('konten.')->group(function () {
            Route::get('/', [DeliverableController::class, 'index'])->name('index');
            Route::get('export', [DeliverableController::class, 'export'])->middleware(['permission:export.data', 'throttle:20,1'])->name('export');
            Route::post('status-massal', [DeliverableController::class, 'bulkChangeStatus'])->middleware('throttle:30,1')->name('status-massal');
            Route::get('{deliverable}', [DeliverableController::class, 'show'])->name('show');
            Route::put('{deliverable}', [DeliverableController::class, 'update'])->name('update');
            Route::delete('{deliverable}', [DeliverableController::class, 'destroy'])->name('destroy');
            Route::post('{deliverable}/status', [DeliverableController::class, 'changeStatus'])->middleware('throttle:60,1')->name('status');
            Route::post('{deliverable}/catatan', [DeliverableController::class, 'storeNote'])->name('catatan.store');
            Route::post('{deliverable}/kiriman/{submission}/terima', [DeliverableController::class, 'acceptSubmission'])->name('kiriman.terima');
            Route::post('{deliverable}/kiriman/{submission}/tolak', [DeliverableController::class, 'rejectSubmission'])->name('kiriman.tolak');
        });

        // Keuangan (FR-PAY). Otorisasi rinci di PaymentRequestPolicy.
        Route::prefix('keuangan')->name('keuangan.')->group(function () {
            Route::prefix('pengajuan')->name('pengajuan.')->group(function () {
                Route::get('/', [PaymentRequestController::class, 'index'])->name('index');
                Route::get('export', [PaymentRequestController::class, 'export'])->middleware(['permission:export.data', 'throttle:20,1'])->name('export');
                Route::get('{paymentRequest}', [PaymentRequestController::class, 'show'])->name('show');
                Route::put('{paymentRequest}', [PaymentRequestController::class, 'update'])->middleware('throttle:30,1')->name('update');
                Route::post('{paymentRequest}/batal', [PaymentRequestController::class, 'cancel'])->name('batal');
                Route::post('{paymentRequest}/catatan', [PaymentRequestController::class, 'storeNote'])->name('catatan.store');
                Route::post('{paymentRequest}/dokumen', [PaymentRequestController::class, 'storeDocument'])->middleware('throttle:30,1')->name('dokumen.store');
                Route::get('{paymentRequest}/dokumen/{attachment}', [PaymentRequestController::class, 'downloadDocument'])->name('dokumen.download');
                Route::delete('{paymentRequest}/dokumen/{attachment}', [PaymentRequestController::class, 'destroyDocument'])->name('dokumen.destroy');
            });

            Route::get('termin', [PaymentTermController::class, 'unpaid'])->name('termin');
            Route::get('termin/export', [PaymentTermController::class, 'exportUnpaid'])->middleware(['permission:export.data', 'throttle:20,1'])->name('termin.export');
            Route::get('riwayat', [PaymentTermController::class, 'history'])->name('riwayat');
            Route::get('riwayat/export', [PaymentTermController::class, 'exportHistory'])->middleware(['permission:export.data', 'throttle:20,1'])->name('riwayat.export');
            Route::post('termin/{term}/bayar', [PaymentTermController::class, 'markPaid'])->middleware('throttle:60,1')->name('termin.bayar');
            Route::post('termin/{term}/koreksi', [PaymentTermController::class, 'revertPaid'])->middleware('throttle:60,1')->name('termin.koreksi');
            Route::get('termin/{term}/bukti/{attachment}', [PaymentTermController::class, 'downloadProof'])->name('termin.bukti.download');
        });

        // Campaign (FR-CMP). Otorisasi rinci di CampaignPolicy.
        Route::prefix('campaign')->name('campaign.')->group(function () {
            Route::get('/', [CampaignController::class, 'index'])->name('index');
            Route::get('export', [CampaignController::class, 'export'])->middleware(['permission:export.data', 'throttle:20,1'])->name('export');
            Route::get('create', [CampaignController::class, 'create'])->name('create');
            Route::post('/', [CampaignController::class, 'store'])->name('store');
            Route::get('{campaign}', [CampaignController::class, 'show'])->name('show');
            Route::get('{campaign}/edit', [CampaignController::class, 'edit'])->name('edit');
            Route::put('{campaign}', [CampaignController::class, 'update'])->name('update');
            Route::patch('{campaign}/status', [CampaignController::class, 'changeStatus'])->name('status');
            Route::delete('{campaign}', [CampaignController::class, 'destroy'])->name('destroy');
        });

        // Produk (FR-PRD-01, FR-PRD-05). Otorisasi rinci di ProductPolicy.
        Route::prefix('produk')->name('produk.')->group(function () {
            Route::get('/', [ProductController::class, 'index'])->name('index');
            Route::get('export', [ProductController::class, 'export'])->middleware(['permission:export.data', 'throttle:20,1'])->name('export');
            Route::get('alokasi', AllocationReportController::class)->name('alokasi');
            Route::get('create', [ProductController::class, 'create'])->name('create');
            Route::post('/', [ProductController::class, 'store'])->middleware('throttle:30,1')->name('store');
            Route::get('{product}', [ProductController::class, 'show'])->name('show');
            Route::get('{product}/edit', [ProductController::class, 'edit'])->name('edit');
            Route::put('{product}', [ProductController::class, 'update'])->name('update');
            Route::patch('{product}/status', [ProductController::class, 'toggleActive'])->name('status');
            Route::delete('{product}', [ProductController::class, 'destroy'])->name('destroy');

            // Gambar produk
            Route::post('{product}/gambar', [ProductImageController::class, 'store'])->middleware('throttle:30,1')->name('gambar.store');
            Route::put('{product}/gambar/urutan', [ProductImageController::class, 'reorder'])->name('gambar.reorder');
            Route::delete('{product}/gambar/{image}', [ProductImageController::class, 'destroy'])->name('gambar.destroy');
        });

        // Notifikasi pengguna sendiri (FR-NTF).
        Route::prefix('notifikasi')->name('notifikasi.')->controller(NotificationController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('ringkas', 'summary')->name('ringkas');
            Route::post('dibaca-semua', 'markAllRead')->name('dibaca-semua');
            Route::get('{notification}/buka', 'open')->name('buka');
            Route::post('{notification}/dibaca', 'markRead')->name('dibaca');
        });

        // Laporan RPT-01 s.d. RPT-07 (FR-RPT) dan export-nya: akses per laporan mengikuti SRS §5.14.
        foreach (ReportController::REPORTS as $jenis => $report) {
            Route::middleware("permission:{$report['permission']}")->group(function () use ($jenis) {
                Route::get("laporan/{$jenis}", [ReportController::class, 'show'])->defaults('jenis', $jenis)->name("laporan.{$jenis}");
                Route::get("laporan/{$jenis}/export", [ReportController::class, 'export'])->defaults('jenis', $jenis)->middleware(['permission:export.data', 'throttle:20,1'])->name("laporan.{$jenis}.export");
            });
        }

        Route::prefix('pengaturan')->name('pengaturan.')->group(function () {
            // Pengguna internal (Superadmin)
            Route::middleware('permission:users.manage')->group(function () {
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

            // Hak akses per role (Superadmin): matriks permission, aturan pengaman di Permissions.
            Route::middleware('permission:roles.manage')->prefix('hak-akses')->name('hak-akses.')->controller(RolePermissionController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::put('/', 'update')->middleware('throttle:20,1')->name('update');
                Route::post('{role}/default', 'reset')->middleware('throttle:20,1')->name('reset');
            });

            // Sistem: ambang batas (FR-SET-03) dan antrean/job gagal (FR-SET-04).
            Route::get('sistem', [SystemController::class, 'index'])
                ->middleware('permission:settings.manage|system.jobs.view')
                ->name('sistem');
            Route::put('sistem', [SystemController::class, 'update'])
                ->middleware(['permission:settings.manage', 'throttle:20,1'])
                ->name('sistem.update');
            Route::patch('sistem/error/{error}/selesai', [SystemController::class, 'resolveError'])
                ->middleware(['permission:system.jobs.view', 'throttle:60,1'])
                ->name('sistem.error.selesai');

            // Master data (FR-SET-02): dibaca `master.view`, diubah `settings.manage`
            Route::prefix('master')->name('master.')->group(function () {
                $jenis = implode('|', array_map(fn (MasterDataType $t) => $t->value, MasterDataType::cases()));

                Route::get('/', fn () => to_route('internal.pengaturan.master.index', MasterDataType::cases()[0]))
                    ->middleware('permission:master.view')
                    ->name('home');
                Route::get('{jenis}', [MasterDataController::class, 'index'])
                    ->middleware('permission:master.view')
                    ->where('jenis', $jenis)
                    ->name('index');

                Route::middleware('permission:settings.manage')->where(['jenis' => $jenis, 'id' => '[0-9]+'])->group(function () {
                    Route::post('{jenis}', [MasterDataController::class, 'store'])->name('store');
                    Route::put('{jenis}/{id}', [MasterDataController::class, 'update'])->name('update');
                    Route::patch('{jenis}/{id}/status', [MasterDataController::class, 'toggleActive'])->name('status');
                });
            });
        });
    });
