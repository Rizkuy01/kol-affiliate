import AppLogo from '@/components/app-logo';
import AppToaster from '@/components/app-toaster';
import AppearanceMenu from '@/components/appearance-menu';
import InitialsAvatar from '@/components/initials-avatar';
import GlobalSearch from '@/components/internal/global-search';
import { mainNavigation, settingsNavigation } from '@/components/internal/navigation';
import NotificationBell from '@/components/notifications/notification-bell';
import { Button } from '@/components/ui/button';
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/components/ui/collapsible';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Sheet, SheetContent, SheetDescription, SheetTitle, SheetTrigger } from '@/components/ui/sheet';
import { useCan } from '@/hooks/use-can';
import { cn } from '@/lib/utils';
import { type AuthenticatedSharedData, type BreadcrumbItem, type NavItem, type SharedData } from '@/types';
import { Link, router, usePage } from '@inertiajs/react';
import { CaretDownIcon, CaretRightIcon, ListIcon, SignOutIcon, UserIcon, WarningIcon } from '@phosphor-icons/react';
import { useEffect, useState, type ReactNode } from 'react';

interface InternalLayoutProps {
    children: ReactNode;
    breadcrumbs?: BreadcrumbItem[];
}

/**
 * Layout Area Internal (`/app`): sidebar 240px di desktop, menu slide-over di mobile
 * (design system: Layout & Spacing; mockup ref/master_data_talent_*.html).
 */
export default function InternalLayout({ children, breadcrumbs = [] }: InternalLayoutProps) {
    const [mobileOpen, setMobileOpen] = useState(false);

    useEffect(() => router.on('navigate', () => setMobileOpen(false)), []);

    return (
        <div className="bg-surface flex min-h-svh">
            <aside className="sticky top-0 hidden h-svh w-64 shrink-0 flex-col px-3 py-5 lg:flex">
                <SidebarContent />
            </aside>

            <div className="flex min-w-0 flex-1 flex-col">
                <header className="bg-surface/80 sticky top-0 z-20 flex h-16 items-center gap-3 px-4 backdrop-blur-md md:px-8 lg:pl-2">
                    <Sheet open={mobileOpen} onOpenChange={setMobileOpen}>
                        <SheetTrigger asChild>
                            <Button variant="ghost" size="icon-sm" className="lg:hidden" aria-label="Buka menu">
                                <ListIcon className="size-5" />
                            </Button>
                        </SheetTrigger>
                        <SheetContent side="left" className="bg-surface flex w-72 flex-col px-3 py-5">
                            <SheetTitle className="sr-only">Menu utama</SheetTitle>
                            <SheetDescription className="sr-only">Navigasi Area Internal</SheetDescription>
                            <SidebarContent />
                        </SheetContent>
                    </Sheet>

                    <Breadcrumbs items={breadcrumbs} />

                    <div className="ml-auto flex items-center gap-1">
                        <GlobalSearch />
                        <SystemAlertLink />
                        <NotificationBell area="internal" />
                        <UserMenu />
                    </div>
                </header>

                <main className="mx-auto flex w-full max-w-[1320px] flex-1 flex-col gap-6 px-4 pt-2 pb-10 md:px-8 lg:pl-2">
                    <AppToaster />
                    {children}
                </main>
            </div>
        </div>
    );
}

function SidebarContent() {
    const can = useCan();
    const { auth } = usePage<AuthenticatedSharedData>().props;
    const allowed = (permission?: string | string[]) => !permission || [permission].flat().some((p) => can(p));
    const visible = (items: NavItem[]) =>
        items
            .filter((item) => allowed(item.permission))
            .map((item) => (item.children ? { ...item, children: item.children.filter((child) => allowed(child.permission)) } : item))
            .filter((item) => !item.children || item.children.length > 0);
    const settings = visible(settingsNavigation);

    return (
        <div className="flex h-full flex-col gap-7">
            <Link href={route('internal.dashboard')} className="px-2.5">
                <AppLogo subtitle={auth.user.role_label} />
            </Link>

            {/* Logo tetap di atas; daftar menu bisa digulir saat layar pendek atau grup menu terbuka. */}
            <div className="-mx-3 flex min-h-0 flex-1 flex-col gap-7 overflow-y-auto overscroll-contain px-3 pb-2 [scrollbar-width:thin]">
                <nav aria-label="Menu utama" className="flex flex-col gap-0.5">
                    <SectionLabel>Menu</SectionLabel>
                    {visible(mainNavigation).map((item) => (
                        <NavLink key={item.title} item={item} />
                    ))}
                </nav>

                {settings.length > 0 && (
                    <nav aria-label="Pengaturan" className="flex flex-col gap-0.5">
                        <SectionLabel>Pengaturan</SectionLabel>
                        {settings.map((item) => (
                            <NavLink key={item.title} item={item} />
                        ))}
                    </nav>
                )}
            </div>
        </div>
    );
}

/**
 * Penanda masalah sistem untuk pemantau (`system.jobs.view`): langsung menuju Pengaturan → Sistem.
 * Tampil hanya bila ada error belum ditangani atau job gagal dalam 24 jam.
 */
function SystemAlertLink() {
    const { systemAlert } = usePage<SharedData>().props;
    if (!systemAlert) return null;

    const total = systemAlert.errors + systemAlert.failedJobs;
    const parts = [
        systemAlert.errors > 0 && `${systemAlert.errors} error belum ditangani`,
        systemAlert.failedJobs > 0 && `${systemAlert.failedJobs} job gagal (24 jam)`,
    ].filter(Boolean);

    return (
        <Link
            href={route('internal.pengaturan.sistem')}
            title={parts.join(', ')}
            aria-label={`Masalah sistem: ${parts.join(', ')}`}
            className="bg-error-container text-on-error-container text-label-md hover:bg-error-container/80 focus-visible:ring-ring mr-1 inline-flex h-8 items-center gap-1.5 rounded-lg px-2.5 transition-colors focus-visible:ring-2 focus-visible:outline-none"
        >
            <WarningIcon weight="fill" className="size-4" aria-hidden="true" />
            <span className="tabular">{total}</span>
            <span className="hidden sm:inline">masalah sistem</span>
        </Link>
    );
}

function SectionLabel({ children }: { children: ReactNode }) {
    return <p className="text-label-md text-on-surface-variant px-2.5 pb-1.5">{children}</p>;
}

/** Gaya item menu: aktif tampil sebagai "kartu" putih di atas latar abu. */
const navItemClass = (active: boolean) =>
    cn(
        'text-label-lg flex h-9 w-full cursor-pointer items-center gap-2.5 rounded-lg px-2.5 transition-[background-color,color,box-shadow] duration-150',
        active
            ? 'bg-surface-container-lowest text-on-surface shadow-[0_1px_2px_rgba(15,40,55,0.08),0_0_0_1px_rgba(15,40,55,0.04)]'
            : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface',
    );

function NavLink({ item }: { item: NavItem }) {
    return item.children ? <NavGroup item={item} /> : <NavSingle item={item} />;
}

/** Menu dengan submenu: klik untuk buka/tutup; otomatis terbuka jika salah satu submenu aktif. */
function NavGroup({ item }: { item: NavItem }) {
    const isActive = route().current(item.active);
    const [open, setOpen] = useState(isActive);
    const Icon = item.icon;
    const { navBadges = {} } = usePage<SharedData>().props;
    const groupBadges = item.children!.map((child) => navBadges[child.routeName]).filter((b) => b !== undefined);
    const groupBadge = groupBadges.length
        ? { count: groupBadges.reduce((sum, b) => sum + b.count, 0), label: groupBadges.map((b) => b.label).join(', ') }
        : undefined;

    return (
        <Collapsible open={open} onOpenChange={setOpen}>
            <CollapsibleTrigger className={navItemClass(false)}>
                <Icon weight={isActive ? 'fill' : 'regular'} className={cn('size-[18px]', isActive && 'text-primary')} aria-hidden="true" />
                <span className={cn('flex-1 text-left', isActive && 'text-on-surface')}>{item.title}</span>
                {/* Saat submenu tertutup, angka penanda dipindah ke menu induk agar tetap terlihat. */}
                {!open && <NavBadge badge={groupBadge} />}
                <CaretDownIcon className={cn('size-4 transition-transform duration-200', open && 'rotate-180')} aria-hidden="true" />
            </CollapsibleTrigger>
            <CollapsibleContent className="overflow-hidden">
                <ul className="border-outline-variant mt-0.5 mb-1 ml-[19px] flex flex-col gap-0.5 border-l pl-2.5">
                    {item.children!.map((child) => {
                        const childActive = route().current(child.routeName, child.params);
                        return (
                            <li key={child.title} className="relative">
                                {childActive && (
                                    <span className="bg-primary absolute top-1.5 bottom-1.5 -left-[11px] w-0.5 rounded-full" aria-hidden="true" />
                                )}
                                <Link
                                    href={route(child.routeName, child.params)}
                                    aria-current={childActive ? 'page' : undefined}
                                    className={cn(
                                        'text-body-md flex items-center gap-2 rounded-lg px-2.5 py-1.5 transition-colors duration-150',
                                        childActive
                                            ? 'bg-surface-container-lowest text-on-surface font-semibold shadow-[0_1px_2px_rgba(15,40,55,0.08)]'
                                            : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface',
                                    )}
                                >
                                    <span className="flex-1">{child.title}</span>
                                    <NavBadge badge={navBadges[child.routeName]} />
                                </Link>
                            </li>
                        );
                    })}
                </ul>
            </CollapsibleContent>
        </Collapsible>
    );
}

/** Angka penanda merah di menu, mis. jumlah termin lewat jatuh tempo. */
function NavBadge({ badge }: { badge?: { count: number; label: string } }) {
    if (!badge || badge.count <= 0) return null;

    return (
        <span
            title={badge.label}
            className="bg-error text-label-sm tabular text-on-error inline-flex h-5 min-w-5 items-center justify-center rounded-full px-1.5 font-semibold"
        >
            <span aria-hidden="true">{badge.count > 99 ? '99+' : badge.count}</span>
            <span className="sr-only">{badge.label}</span>
        </span>
    );
}

function NavSingle({ item }: { item: NavItem }) {
    const isActive = route().current(item.active);
    const Icon = item.icon;

    return (
        <Link href={route(item.routeName)} aria-current={isActive ? 'page' : undefined} className={navItemClass(isActive)}>
            <Icon weight={isActive ? 'fill' : 'regular'} className={cn('size-[18px]', isActive && 'text-primary')} aria-hidden="true" />
            {item.title}
        </Link>
    );
}

function Breadcrumbs({ items }: { items: BreadcrumbItem[] }) {
    if (items.length === 0) return null;

    return (
        <nav aria-label="Breadcrumb" className="hidden min-w-0 md:block">
            <ol className="text-body-md text-on-surface-variant flex items-center gap-1.5">
                {items.map((item, index) => {
                    const last = index === items.length - 1;
                    return (
                        <li key={`${item.title}-${index}`} className="flex min-w-0 items-center gap-1.5">
                            {item.href && !last ? (
                                <Link href={item.href} className="hover:text-on-surface truncate">
                                    {item.title}
                                </Link>
                            ) : (
                                <span className={cn('truncate', last && 'text-on-surface font-medium')} aria-current={last ? 'page' : undefined}>
                                    {item.title}
                                </span>
                            )}
                            {!last && <CaretRightIcon className="size-4 shrink-0" aria-hidden="true" />}
                        </li>
                    );
                })}
            </ol>
        </nav>
    );
}

function UserMenu() {
    const { auth } = usePage<AuthenticatedSharedData>().props;

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <button
                    type="button"
                    className="hover:bg-surface-container-lowest focus-visible:ring-primary flex cursor-pointer items-center gap-2.5 rounded-xl py-1.5 pr-2 pl-1.5 transition-[background-color,box-shadow] duration-150 hover:shadow-[0_1px_2px_rgba(15,40,55,0.08)] focus-visible:ring-2 focus-visible:outline-none"
                >
                    <InitialsAvatar name={auth.user.name} size="sm" />
                    <span className="hidden text-left sm:block">
                        <span className="text-title-sm text-on-surface block leading-none">{auth.user.name}</span>
                        <span className="text-body-sm text-on-surface-variant mt-0.5 block">{auth.user.role_label}</span>
                    </span>
                    <CaretDownIcon className="text-on-surface-variant size-4" aria-hidden="true" />
                </button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-60">
                <DropdownMenuLabel className="font-normal">
                    <p className="text-title-sm text-on-surface truncate">{auth.user.name}</p>
                    <p className="text-body-sm text-on-surface-variant truncate">{auth.user.email}</p>
                </DropdownMenuLabel>
                <DropdownMenuSeparator />
                <DropdownMenuItem asChild>
                    <Link href={route('internal.akun.edit')} className="w-full cursor-pointer">
                        <UserIcon className="mr-2 size-4" />
                        Akun saya
                    </Link>
                </DropdownMenuItem>
                <DropdownMenuSeparator />
                <AppearanceMenu />
                <DropdownMenuSeparator />
                <DropdownMenuItem asChild>
                    <Link href={route('logout')} method="post" as="button" className="w-full cursor-pointer">
                        <SignOutIcon className="mr-2 size-4" />
                        Keluar
                    </Link>
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
