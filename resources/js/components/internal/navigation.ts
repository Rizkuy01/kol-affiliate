import { type NavItem } from '@/types';
import { Database, LayoutDashboard, Users } from 'lucide-react';

/**
 * Menu sidebar Area Internal. Item hanya tampil jika user memiliki `permission`
 * (SRS §6.1). Modul baru menambahkan itemnya di sini saat route-nya tersedia.
 */
export const mainNavigation: NavItem[] = [
    { title: 'Dashboard', routeName: 'internal.dashboard', active: 'internal.dashboard', icon: LayoutDashboard },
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
        title: 'Master data',
        routeName: 'internal.pengaturan.master.home',
        active: 'internal.pengaturan.master.*',
        icon: Database,
        permission: 'master.view',
    },
];
