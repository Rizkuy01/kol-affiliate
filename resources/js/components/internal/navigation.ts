import { type NavItem } from '@/types';
import { Contact, Database, Handshake, LayoutDashboard, Megaphone, Users } from 'lucide-react';

const masterDataRoute = 'internal.pengaturan.master.index';

/**
 * Menu sidebar Area Internal. Item hanya tampil jika user memiliki `permission`
 * (SRS §6.1). Modul baru menambahkan itemnya di sini saat route-nya tersedia.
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
];

export const settingsNavigation: NavItem[] = [
    {
        title: 'Pengguna',
        routeName: 'internal.pengaturan.pengguna.index',
        active: 'internal.pengaturan.pengguna.*',
        icon: Users,
        permission: 'users.manage',
    },
];
