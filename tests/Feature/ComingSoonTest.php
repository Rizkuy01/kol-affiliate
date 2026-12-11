<?php

use App\Domain\User\Enums\Role;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Menu yang modulnya belum dibuat menampilkan halaman "sedang dikembangkan",
| tetapi tetap dijaga permission sesuai SRS Lampiran A dan §5.14.
*/

test('menu internal yang belum dibuat menampilkan halaman sedang dikembangkan', function () {
    $this->actingAs(userWithRole(Role::Admin))
        ->get('/app/laporan/kerja-sama')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('coming-soon')
            ->where('page.area', 'internal')
            ->where('page.title', 'Rekap kerja sama'));
});

test('halaman sementara tetap mengikuti permission', function (Role $role, string $url, int $status) {
    $this->actingAs(userWithRole($role))->get($url)->assertStatus($status);
})->with([
    'Finance tidak melihat pengiriman' => [Role::Finance, '/app/pengiriman', 403],
    'Finance tidak melihat konten' => [Role::Finance, '/app/konten', 403],
    'Finance melihat rekap produk barter' => [Role::Finance, '/app/laporan/produk-barter', 200],
    'Finance melihat laporan pembayaran' => [Role::Finance, '/app/laporan/pembayaran', 200],
    'Finance tidak melihat rekap kerja sama' => [Role::Finance, '/app/laporan/kerja-sama', 403],
    'Management melihat ringkasan campaign' => [Role::Management, '/app/laporan/campaign', 200],
    'hanya Admin melihat aktivasi portal' => [Role::Management, '/app/laporan/portal-talent', 403],
    'Admin melihat aktivasi portal' => [Role::Admin, '/app/laporan/portal-talent', 200],
    'Superadmin tidak melihat laporan' => [Role::Superadmin, '/app/laporan/kerja-sama', 403],
    'Superadmin melihat pengaturan sistem' => [Role::Superadmin, '/app/pengaturan/sistem', 200],
    'Admin tidak melihat pengaturan sistem' => [Role::Admin, '/app/pengaturan/sistem', 403],
    'semua role internal melihat notifikasi' => [Role::Finance, '/app/notifikasi', 200],
]);

test('menu portal yang belum dibuat memakai tampilan portal', function () {
    $talent = userWithRole(Role::Talent);

    foreach (['kerja-sama', 'konten', 'pembayaran', 'profil', 'notifikasi'] as $page) {
        $this->actingAs($talent)
            ->get("/portal/{$page}")
            ->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('coming-soon')->where('page.area', 'portal'));
    }

    $this->actingAs($talent)->get('/app/pengiriman')->assertForbidden();
});
