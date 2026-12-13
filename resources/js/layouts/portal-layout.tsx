import AppLogoIcon from '@/components/app-logo-icon';
import AppToaster from '@/components/app-toaster';
import AppearanceMenu from '@/components/appearance-menu';
import InitialsAvatar from '@/components/initials-avatar';
import NotificationBell from '@/components/notifications/notification-bell';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { cn } from '@/lib/utils';
import { type AuthenticatedSharedData } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import { ArrowLeftIcon, HandshakeIcon, HouseIcon, type Icon, SignOutIcon, UserIcon, VideoCameraIcon, WalletIcon } from '@phosphor-icons/react';
import { type ReactNode } from 'react';

interface PortalNavItem {
    title: string;
    routeName: string;
    active: string;
    icon: Icon;
}

/** Navigasi bawah Portal Talent (FR-PTL-02, SRS §6.2). */
const portalNavigation: PortalNavItem[] = [
    { title: 'Beranda', routeName: 'portal.home', active: 'portal.home', icon: HouseIcon },
    { title: 'Kerja sama', routeName: 'portal.kerja-sama', active: 'portal.kerja-sama*', icon: HandshakeIcon },
    { title: 'Konten', routeName: 'portal.konten', active: 'portal.konten*', icon: VideoCameraIcon },
    { title: 'Pembayaran', routeName: 'portal.pembayaran', active: 'portal.pembayaran*', icon: WalletIcon },
    { title: 'Profil', routeName: 'portal.profil', active: 'portal.profil*', icon: UserIcon },
];

/** Layout Portal Talent (`/portal`), mobile-first (SRS §3.3, BR-TPL-10). */
/**
 * `back`: tautan kembali untuk halaman detail; menggantikan logo di header.
 * `heading`: judul di header menjadi h1 untuk halaman yang tidak punya judul sendiri.
 */
export default function PortalLayout({
    children,
    title,
    back,
    heading = false,
}: {
    children: ReactNode;
    title?: string;
    back?: string;
    heading?: boolean;
}) {
    const TitleTag = heading ? 'h1' : 'p';

    return (
        <div className="bg-surface flex min-h-svh flex-col">
            <header className="bg-surface/80 border-outline-variant/70 sticky top-0 z-20 border-b backdrop-blur-md">
                <div className="mx-auto flex h-14 max-w-2xl items-center gap-3 px-4">
                    {back ? (
                        <Link
                            href={back}
                            className="text-on-surface hover:bg-surface-container -ml-2 flex size-11 items-center justify-center rounded-full"
                            aria-label="Kembali"
                        >
                            <ArrowLeftIcon className="size-5" aria-hidden="true" />
                        </Link>
                    ) : (
                        <Link href={route('portal.home')} className="-ml-1.5 flex size-11 items-center justify-center" aria-label="Beranda">
                            <AppLogoIcon size="sm" />
                        </Link>
                    )}
                    <TitleTag className="text-title-md text-on-surface min-w-0 flex-1 truncate">{title ?? 'KOL & Affiliate'}</TitleTag>
                    <NotificationBell area="portal" className="size-11 rounded-full" />
                    <PortalUserMenu />
                </div>
            </header>

            <main className="mx-auto flex w-full max-w-2xl flex-1 flex-col gap-4 px-4 pt-4 pb-24">
                <AppToaster position="top-center" />
                {children}
            </main>

            <nav
                aria-label="Navigasi portal"
                className="bg-surface-container-lowest border-outline-variant fixed inset-x-0 bottom-0 z-20 border-t pb-[env(safe-area-inset-bottom)]"
            >
                <ul className="mx-auto flex max-w-2xl">
                    {portalNavigation.map((item) => {
                        const isActive = route().current(item.active);
                        const Icon = item.icon;
                        return (
                            <li key={item.routeName} className="flex-1">
                                <Link
                                    href={route(item.routeName)}
                                    aria-current={isActive ? 'page' : undefined}
                                    className={cn(
                                        'text-label-sm flex min-h-14 flex-col items-center justify-center gap-1 transition-colors duration-100',
                                        isActive ? 'text-primary' : 'text-on-surface-variant hover:text-on-surface',
                                    )}
                                >
                                    <span
                                        className={cn(
                                            'flex h-7 w-14 items-center justify-center rounded-full transition-colors',
                                            isActive && 'bg-primary-soft text-on-primary-soft',
                                        )}
                                    >
                                        <Icon weight={isActive ? 'fill' : 'regular'} className="size-5" aria-hidden="true" />
                                    </span>
                                    {item.title}
                                </Link>
                            </li>
                        );
                    })}
                </ul>
            </nav>
        </div>
    );
}

function PortalUserMenu() {
    const { auth } = usePage<AuthenticatedSharedData>().props;

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <button
                    type="button"
                    aria-label="Menu akun"
                    className="focus-visible:ring-primary flex size-11 cursor-pointer items-center justify-center rounded-full focus-visible:ring-2 focus-visible:outline-none"
                >
                    <InitialsAvatar name={auth.user.name} />
                </button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-60">
                <DropdownMenuLabel className="font-normal">
                    <p className="text-title-sm text-on-surface truncate">{auth.user.name}</p>
                    <p className="text-body-sm text-on-surface-variant truncate">{auth.user.email}</p>
                </DropdownMenuLabel>
                <DropdownMenuSeparator />
                <AppearanceMenu />
                <DropdownMenuSeparator />
                <DropdownMenuItem asChild>
                    <Link href={route('logout')} method="post" as="button" className="min-h-11 w-full cursor-pointer">
                        <SignOutIcon className="mr-2 size-4" />
                        Keluar
                    </Link>
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
