import { type NavItem } from '@/types';
import {
    ChartColumn,
    Contact,
    Database,
    Handshake,
    LayoutDashboard,
    Megaphone,
    Package,
    Settings2,
    ShieldCheck,
    Truck,
    Users,
    Video,
    Wallet,
} from 'lucide-react';

const masterDataRoute = 'internal.pengaturan.master.index';

/**
 * Menu sidebar Area Internal, mengikuti peta halaman SRS §6.1. Item hanya
 * tampil jika user memiliki `permission` (Lampiran A). Menu yang modulnya
 * belum dibuat mengarah ke halaman "sedang dikembangkan" (ComingSoonController).
 */
export const mainNavigation: NavItem[] = [
    { title: 'Dashboard', routeName: 'internal.dashboard', active: 'internal.dashboard', icon: LayoutDashboard },
    { title: 'Talent', routeName: 'internal.talent.index', active: 'internal.talent.*', icon: Contact, permission: 'talents.view' },
    { title: 'Campaign', routeName: 'internal.campaign.index', active: 'internal.campaign.*', icon: Megaphone, permission: 'campaigns.view' },
    {
        title: 'Kerja sama',
        routeName: 'internal.collaboration.index',
        active: 'internal.collaboration.*',
        icon: Handshake,
        permission: 'collaborations.view',
    },
    {
        title: 'Produk',
        routeName: 'internal.produk.index',
        active: 'internal.produk.*',
        icon: Package,
        permission: 'products.view',
        children: [
            { title: 'Master produk', routeName: 'internal.produk.index' },
            { title: 'Rekap alokasi', routeName: 'internal.produk.alokasi' },
        ],
    },
    { title: 'Pengiriman', routeName: 'internal.pengiriman.index', active: 'internal.pengiriman.*', icon: Truck, permission: 'shipments.view' },
    { title: 'Konten', routeName: 'internal.konten.index', active: 'internal.konten.*', icon: Video, permission: 'deliverables.view' },
    {
        title: 'Keuangan',
        routeName: 'internal.keuangan.pengajuan.index',
        active: 'internal.keuangan.*',
        icon: Wallet,
        permission: 'payments.view',
        children: [
            { title: 'Pengajuan', routeName: 'internal.keuangan.pengajuan.index' },
            { title: 'Termin belum dibayar', routeName: 'internal.keuangan.termin' },
            { title: 'Riwayat pembayaran', routeName: 'internal.keuangan.riwayat' },
        ],
    },
    {
        title: 'Laporan',
        routeName: 'internal.laporan.kerja-sama',
        active: 'internal.laporan.*',
        icon: ChartColumn,
        permission: ['reports.operational', 'reports.finance', 'talents.invite'],
        // Akses per laporan mengikuti SRS §5.14; harus sama dengan ReportController::REPORTS.
        children: [
            { title: 'Rekap kerja sama', routeName: 'internal.laporan.kerja-sama', permission: 'reports.operational' },
            { title: 'Rekap produk barter', routeName: 'internal.laporan.produk-barter', permission: 'reports.finance' },
            { title: 'Status pengiriman', routeName: 'internal.laporan.pengiriman', permission: 'reports.operational' },
            { title: 'Penyelesaian konten', routeName: 'internal.laporan.konten', permission: 'reports.operational' },
            { title: 'Pengajuan & pembayaran', routeName: 'internal.laporan.pembayaran', permission: 'reports.finance' },
            { title: 'Ringkasan campaign', routeName: 'internal.laporan.campaign', permission: 'reports.operational' },
            { title: 'Aktivasi portal talent', routeName: 'internal.laporan.portal-talent', permission: 'talents.invite' },
        ],
    },
];

export const settingsNavigation: NavItem[] = [
    {
        title: 'Pengguna',
        routeName: 'internal.pengaturan.pengguna.index',
        active: 'internal.pengaturan.pengguna.*',
        icon: Users,
        permission: 'users.manage',
    },
    {
        title: 'Hak akses',
        routeName: 'internal.pengaturan.hak-akses.index',
        active: 'internal.pengaturan.hak-akses.*',
        icon: ShieldCheck,
        permission: 'roles.manage',
    },
    {
        title: 'Master data',
        routeName: 'internal.pengaturan.master.home',
        active: 'internal.pengaturan.master.*',
        icon: Database,
        permission: 'master.view',
        // Slug harus sama dengan App\Domain\MasterData\Enums\MasterDataType.
        children: [
            { title: 'Ekspedisi', routeName: masterDataRoute, params: { jenis: 'ekspedisi' } },
            { title: 'Platform', routeName: masterDataRoute, params: { jenis: 'platform' } },
            { title: 'Format konten', routeName: masterDataRoute, params: { jenis: 'format-konten' } },
            { title: 'Niche', routeName: masterDataRoute, params: { jenis: 'niche' } },
            { title: 'Jenis pembayaran', routeName: masterDataRoute, params: { jenis: 'jenis-pembayaran' } },
        ],
    },
    {
        title: 'Sistem',
        routeName: 'internal.pengaturan.sistem',
        active: 'internal.pengaturan.sistem',
        icon: Settings2,
        permission: ['settings.manage', 'system.jobs.view'],
    },
];
