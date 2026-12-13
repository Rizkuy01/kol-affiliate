<?php

namespace App\Http\Middleware;

use App\Domain\Payment\Models\PaymentTerm;
use App\Domain\Setting\SystemAlert;
use App\Http\Resources\AuthUserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Props bersama. Data user wajib melewati Resource agar field sensitif
     * tidak ikut terkirim ke browser (SRS §3.4).
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user ? AuthUserResource::make($user)->resolve($request) : null,
            ],
            // Jumlah notifikasi belum dibaca untuk lonceng (FR-NTF-01).
            // Nama berbeda dari prop halaman `notifications` agar tidak saling menimpa.
            'unreadNotifications' => fn () => $user?->unreadNotifications()->count(),
            // Peringatan header untuk pemantau sistem: error belum ditangani dan job gagal 24 jam terakhir.
            'systemAlert' => fn () => $user?->can('system.jobs.view') ? SystemAlert::forHeader() : null,
            'navBadges' => fn () => $this->navBadges($user),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                // Hasil ubah status massal pengiriman: daftar yang diubah dan yang dilewati.
                'bulkResult' => fn () => $request->session()->get('bulkResult'),
            ],
        ];
    }

    /**
     * Angka penanda menu: nama route => {count, label}. Hanya yang lebih dari nol.
     *
     * @return array<string, array{count: int, label: string}>
     */
    private function navBadges(?User $user): array
    {
        $badges = [];

        if ($user?->can('payments.view')) {
            $overdue = PaymentTerm::query()->overdue()->count();
            if ($overdue > 0) {
                $badges['internal.keuangan.termin'] = ['count' => $overdue, 'label' => "{$overdue} termin lewat jatuh tempo"];
            }
        }

        return $badges;
    }
}
