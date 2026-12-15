<?php

namespace App\Domain\User;

use App\Domain\User\Enums\Role;

/**
 * Satu sumber untuk hak akses (SRS Lampiran A): daftar permission beserta grup,
 * label, dan penjelasannya, matriks default per role, serta aturan pengaman
 * yang berlaku saat Superadmin mengatur hak akses dari halaman Pengaturan.
 */
final class Permissions
{
    /**
     * Grup => [permission => [label, penjelasan, catatan?]]. Urutan di sini adalah urutan di halaman.
     *
     * @var array<string, array<string, array{0: string, 1: string, 2?: string}>>
     */
    public const GROUPS = [
        'Talent' => [
            'talents.view' => ['Lihat talent', 'Membuka daftar dan detail talent.'],
            'talents.manage' => ['Kelola talent', 'Menambah, mengubah, dan menghapus talent beserta alamat dan akun sosialnya.'],
            'talents.view_sensitive' => ['Lihat & ubah data sensitif', 'NPWP, rekening bank, dan file KTP/NPWP talent.'],
            'talents.invite' => ['Undang ke portal', 'Mengirim undangan portal, mengaktifkan/menonaktifkan akun portal, dan laporan aktivasi portal.'],
            'talents.anonymize' => ['Anonimisasi talent', 'Menghapus identitas talent secara permanen atas permintaan pemilik data (UU PDP).'],
        ],
        'Campaign' => [
            'campaigns.view' => ['Lihat campaign', 'Membuka daftar dan detail campaign.'],
            'campaigns.manage' => ['Kelola campaign', 'Menambah, mengubah, mengubah status, dan menghapus campaign.'],
        ],
        'Kerja sama' => [
            'collaborations.view' => ['Lihat kerja sama', 'Membuka daftar dan detail kerja sama.'],
            'collaborations.manage' => ['Kelola kerja sama', 'Menambah, mengubah, mengubah status, alokasi produk, dan dokumen kerja sama.'],
        ],
        'Produk' => [
            'products.view' => ['Lihat produk', 'Membuka master produk dan rekap alokasi.'],
            'products.manage' => ['Kelola produk', 'Menambah, mengubah, menonaktifkan produk, dan mengelola gambarnya.'],
        ],
        'Pengiriman' => [
            'shipments.view' => ['Lihat pengiriman', 'Membuka daftar dan detail pengiriman.'],
            'shipments.manage' => ['Kelola pengiriman', 'Membuat pengiriman, mengubah status, dan memverifikasi konfirmasi terima.'],
        ],
        'Konten' => [
            'deliverables.view' => ['Lihat konten', 'Membuka daftar dan detail konten.'],
            'deliverables.manage' => ['Kelola konten', 'Membuat konten, mengubah status, dan memeriksa kiriman talent.'],
        ],
        'Keuangan' => [
            'payments.view' => ['Lihat pembayaran', 'Membuka pengajuan, termin, dan riwayat pembayaran.'],
            'payments.create' => ['Buat pengajuan', 'Membuat, mengubah, dan membatalkan pengajuan pembayaran.'],
            'payments.view_bank' => ['Lihat rekening lengkap', 'Nomor rekening tampil utuh, tidak tersamar.'],
            'payments.mark_paid' => ['Tandai dibayar', 'Menandai termin dibayar dan mengoreksi tanda dibayar.'],
            'payments.add_note' => ['Catatan Finance', 'Menambah catatan pada pengajuan pembayaran.'],
        ],
        'Laporan' => [
            'reports.operational' => ['Laporan operasional', 'Rekap kerja sama, status pengiriman, penyelesaian konten, dan ringkasan campaign.'],
            'reports.finance' => ['Laporan keuangan', 'Rekap produk barter serta pengajuan dan pembayaran.'],
            'reports.management' => ['Laporan management', 'Dashboard dan laporan khusus management.', 'Fitur belum tersedia (V2).'],
        ],
        'Data & sistem' => [
            'export.data' => ['Export data', 'Mengunduh daftar dan laporan dalam format XLSX/CSV.'],
            'activity_log.view' => ['Lihat riwayat', 'Membuka tab Riwayat (log aktivitas) di halaman detail.'],
            'system.jobs.view' => ['Pantau sistem', 'Melihat status antrean dan job yang gagal di halaman Sistem.'],
        ],
        'Pengaturan' => [
            'master.view' => ['Lihat master data', 'Membuka daftar ekspedisi, platform, format konten, niche, dan jenis pembayaran.'],
            'settings.manage' => ['Kelola master data & ambang batas', 'Menambah, mengubah, dan menonaktifkan master data, serta mengubah ambang batas di halaman Sistem.'],
            'users.manage' => ['Kelola pengguna', 'Menambah, mengubah, menonaktifkan pengguna internal.'],
            'roles.manage' => ['Atur hak akses', 'Membuka dan mengubah halaman ini.'],
        ],
    ];

    /** Hak akses portal; tidak tampil di halaman pengaturan. */
    public const PORTAL = 'portal.access';

    /**
     * Permission => role yang memilikinya secara bawaan.
     *
     * Superadmin ikut mengelola seluruh data operasional (keputusan pemilik produk),
     * tetapi tetap tanpa akses data sensitif dan tanpa hak menandai Paid (BRL-17, NFR-SEC-11).
     *
     * @var array<string, list<string>>
     */
    public const DEFAULTS = [
        'users.manage' => ['superadmin'],
        'settings.manage' => ['superadmin'],
        'roles.manage' => ['superadmin'],
        'master.view' => ['superadmin', 'admin', 'finance', 'management'],

        'talents.view' => ['superadmin', 'admin', 'finance', 'management'],
        'talents.manage' => ['superadmin', 'admin'],
        'talents.view_sensitive' => ['admin', 'finance'],
        'talents.invite' => ['superadmin', 'admin'],
        'talents.anonymize' => ['superadmin'],

        'campaigns.view' => ['superadmin', 'admin', 'finance', 'management'],
        'campaigns.manage' => ['superadmin', 'admin'],

        'collaborations.view' => ['superadmin', 'admin', 'finance', 'management'],
        'collaborations.manage' => ['superadmin', 'admin'],

        'products.view' => ['superadmin', 'admin', 'finance', 'management'],
        'products.manage' => ['superadmin', 'admin'],

        'shipments.view' => ['superadmin', 'admin', 'management'],
        'shipments.manage' => ['superadmin', 'admin'],

        'deliverables.view' => ['superadmin', 'admin', 'management'],
        'deliverables.manage' => ['superadmin', 'admin'],

        'payments.view' => ['superadmin', 'admin', 'finance', 'management'],
        'payments.create' => ['superadmin', 'admin'],
        'payments.view_bank' => ['admin', 'finance'],
        'payments.mark_paid' => ['finance'],
        'payments.add_note' => ['finance'],

        'reports.operational' => ['admin', 'management'],
        'reports.finance' => ['admin', 'finance', 'management'],
        'reports.management' => ['management'],

        'export.data' => ['superadmin', 'admin', 'finance', 'management'],
        'activity_log.view' => ['superadmin', 'admin', 'finance', 'management'],
        'system.jobs.view' => ['superadmin'],

        self::PORTAL => ['talent'],
    ];

    /**
     * Hak akses khusus Superadmin: selalu dimiliki Superadmin dan tidak dapat diberikan
     * ke role lain (mencegah role lain menaikkan aksesnya sendiri).
     */
    public const SUPERADMIN_ONLY = ['users.manage', 'roles.manage'];

    /** Selalu dimiliki Superadmin (tetap boleh diberikan ke role lain). */
    public const SUPERADMIN_REQUIRED = ['settings.manage'];

    /** Tidak boleh dimiliki Superadmin (BRL-17, NFR-SEC-11). */
    public const SUPERADMIN_FORBIDDEN = ['talents.view_sensitive', 'payments.view_bank', 'payments.mark_paid'];

    /**
     * Pasangan yang tidak boleh dimiliki satu role sekaligus: pengaju ≠ pembayar (BRL-09).
     *
     * @var list<array{0: string, 1: string}>
     */
    public const CONFLICTS = [['payments.create', 'payments.mark_paid']];

    /**
     * Permission => permission yang wajib ikut dimiliki, agar tombol tidak tampil
     * di halaman yang tidak dapat dibuka.
     *
     * @var array<string, list<string>>
     */
    public const REQUIRES = [
        'talents.manage' => ['talents.view'],
        'talents.view_sensitive' => ['talents.view'],
        'talents.invite' => ['talents.view'],
        'talents.anonymize' => ['talents.view'],
        'campaigns.manage' => ['campaigns.view'],
        'collaborations.manage' => ['collaborations.view'],
        'products.manage' => ['products.view'],
        'shipments.view' => ['collaborations.view'],
        'shipments.manage' => ['shipments.view'],
        'deliverables.view' => ['collaborations.view'],
        'deliverables.manage' => ['deliverables.view'],
        'payments.create' => ['payments.view', 'collaborations.view'],
        'payments.view_bank' => ['payments.view'],
        'payments.mark_paid' => ['payments.view'],
        'payments.add_note' => ['payments.view'],
        'settings.manage' => ['master.view'],
    ];

    /**
     * Role yang hak aksesnya dapat diatur dari halaman Pengaturan.
     *
     * @return list<Role>
     */
    public static function configurableRoles(): array
    {
        return Role::internal();
    }

    /**
     * Semua permission yang dikenal sistem (termasuk akses portal).
     *
     * @return list<string>
     */
    public static function all(): array
    {
        return array_keys(self::DEFAULTS);
    }

    /**
     * Permission yang tampil di halaman Pengaturan.
     *
     * @return list<string>
     */
    public static function configurable(): array
    {
        return array_merge(...array_values(array_map('array_keys', self::GROUPS)));
    }

    /**
     * @return list<string>
     */
    public static function defaultsFor(Role $role): array
    {
        return array_keys(array_filter(self::DEFAULTS, fn (array $roles) => in_array($role->value, $roles, true)));
    }

    public static function label(string $permission): string
    {
        foreach (self::GROUPS as $permissions) {
            if (isset($permissions[$permission])) {
                return $permissions[$permission][0];
            }
        }

        return $permission;
    }

    /**
     * Alasan sel matriks tidak dapat diubah, atau null bila bebas diubah.
     * Konflik (pasangan) tidak termasuk karena bergantung pada isian lain.
     */
    public static function lockReason(Role $role, string $permission): ?string
    {
        $isSuperadmin = $role === Role::Superadmin;

        return match (true) {
            in_array($permission, self::SUPERADMIN_ONLY, true) => 'Khusus Superadmin, tidak dapat diubah.',
            $isSuperadmin && in_array($permission, self::SUPERADMIN_REQUIRED, true) => 'Selalu dimiliki Superadmin.',
            $isSuperadmin && in_array($permission, self::SUPERADMIN_FORBIDDEN, true) => 'Superadmin tidak boleh memiliki hak ini (BRL-17).',
            default => null,
        };
    }

    /**
     * Melengkapi daftar dengan permission yang wajib ikut (REQUIRES), berulang sampai tetap.
     *
     * @param  list<string>  $permissions
     * @return list<string>
     */
    public static function withRequirements(array $permissions): array
    {
        $result = array_values(array_unique($permissions));

        do {
            $before = count($result);
            foreach ($result as $permission) {
                foreach (self::REQUIRES[$permission] ?? [] as $required) {
                    if (! in_array($required, $result, true)) {
                        $result[] = $required;
                    }
                }
            }
        } while (count($result) !== $before);

        return $result;
    }

    /**
     * Pelanggaran aturan pengaman untuk satu role, sebagai pesan yang dapat ditampilkan.
     *
     * @param  list<string>  $permissions  Sudah dilengkapi withRequirements().
     * @return list<string>
     */
    public static function violations(Role $role, array $permissions): array
    {
        $errors = [];
        $has = fn (string $permission) => in_array($permission, $permissions, true);

        foreach (self::SUPERADMIN_ONLY as $permission) {
            if ($role === Role::Superadmin && ! $has($permission)) {
                $errors[] = '"'.self::label($permission).'" harus tetap dimiliki Superadmin.';
            }
            if ($role !== Role::Superadmin && $has($permission)) {
                $errors[] = '"'.self::label($permission).'" hanya untuk Superadmin.';
            }
        }

        if ($role === Role::Superadmin) {
            foreach (self::SUPERADMIN_REQUIRED as $permission) {
                if (! $has($permission)) {
                    $errors[] = '"'.self::label($permission).'" harus tetap dimiliki Superadmin.';
                }
            }
            foreach (self::SUPERADMIN_FORBIDDEN as $permission) {
                if ($has($permission)) {
                    $errors[] = 'Superadmin tidak boleh memiliki "'.self::label($permission).'" (BRL-17).';
                }
            }
        }

        foreach (self::CONFLICTS as [$a, $b]) {
            if ($has($a) && $has($b)) {
                $errors[] = '"'.self::label($a).'" dan "'.self::label($b).'" tidak boleh dimiliki role yang sama (BRL-09).';
            }
        }

        return $errors;
    }
}
