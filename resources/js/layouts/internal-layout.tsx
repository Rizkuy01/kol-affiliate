import AppLogo from '@/components/app-logo';
import FlashMessage from '@/components/flash-message';
import { mainNavigation, settingsNavigation } from '@/components/internal/navigation';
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
import { useInitials } from '@/hooks/use-initials';
import { cn } from '@/lib/utils';
import { type AuthenticatedSharedData, type BreadcrumbItem, type NavItem } from '@/types';
import { Link, router, usePage } from '@inertiajs/react';
import { ChevronDown, ChevronRight, LogOut, Menu, UserRound } from 'lucide-react';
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
            <aside className="bg-surface-container-lowest border-outline-variant sticky top-0 hidden h-svh w-60 shrink-0 flex-col border-r p-4 lg:flex">
                <SidebarContent />
            </aside>

            <div className="flex min-w-0 flex-1 flex-col">
                <header className="bg-surface-container-lowest border-outline-variant sticky top-0 z-20 flex h-16 items-center gap-3 border-b px-4 md:px-6">
                    <Sheet open={mobileOpen} onOpenChange={setMobileOpen}>
                        <SheetTrigger asChild>
                            <Button variant="ghost" size="icon-sm" className="lg:hidden" aria-label="Buka menu">
                                <Menu className="size-5" />
                            </Button>
                        </SheetTrigger>
                        <SheetContent side="left" className="bg-surface-container-lowest flex w-64 flex-col p-4">
                            <SheetTitle className="sr-only">Menu utama</SheetTitle>
                            <SheetDescription className="sr-only">Navigasi Area Internal</SheetDescription>
                            <SidebarContent />
                        </SheetContent>
                    </Sheet>

                    <Breadcrumbs items={breadcrumbs} />

                    <div className="ml-auto">
                        <UserMenu />
                    </div>
                </header>

                <main className="mx-auto flex w-full max-w-[1360px] flex-1 flex-col gap-6 p-4 md:p-6">
                    <FlashMessage />
                    {children}
                </main>
            </div>
        </div>
    );
}

function SidebarContent() {
    const can = useCan();
    const { auth } = usePage<AuthenticatedSharedData>().props;
    const visible = (items: NavItem[]) => items.filter((item) => !item.permission || can(item.permission));
    const settings = visible(settingsNavigation);

    return (
        <div className="flex h-full flex-col justify-between gap-6">
            <div className="flex flex-col gap-6">
                <Link href={route('internal.dashboard')} className="px-2 pt-1">
                    <AppLogo subtitle={auth.user.role_label} />
                </Link>
                <nav aria-label="Menu utama" className="flex flex-col gap-1">
                    {visible(mainNavigation).map((item) => (
                        <NavLink key={item.routeName} item={item} />
                    ))}
                </nav>
            </div>

            {settings.length > 0 && (
                <nav aria-label="Pengaturan" className="border-outline-variant flex flex-col gap-1 border-t pt-4">
                    <p className="text-label-sm text-on-surface-variant px-3 pb-1 uppercase">Pengaturan</p>
                    {settings.map((item) => (
                        <NavLink key={item.routeName} item={item} />
                    ))}
                </nav>
            )}
        </div>
    );
}

function NavLink({ item }: { item: NavItem }) {
    return item.children ? <NavGroup item={item} /> : <NavSingle item={item} />;
}

/** Menu dengan submenu: klik untuk buka/tutup; otomatis terbuka jika salah satu submenu aktif. */
function NavGroup({ item }: { item: NavItem }) {
    const isActive = route().current(item.active);
    const [open, setOpen] = useState(isActive);
    const Icon = item.icon;

    return (
        <Collapsible open={open} onOpenChange={setOpen}>
            <CollapsibleTrigger
                className={cn(
                    'text-label-lg flex w-full cursor-pointer items-center gap-3 rounded px-3 py-2 transition-colors duration-100',
                    isActive ? 'text-primary' : 'text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface',
                )}
            >
                <Icon className="size-5" aria-hidden="true" />
                <span className="flex-1 text-left">{item.title}</span>
                <ChevronDown className={cn('size-4 transition-transform duration-200', open && 'rotate-180')} aria-hidden="true" />
            </CollapsibleTrigger>
            <CollapsibleContent className="overflow-hidden">
                <ul className="border-outline-variant mt-1 ml-[22px] flex flex-col gap-0.5 border-l pl-3">
                    {item.children!.map((child) => {
                        const childActive = route().current(child.routeName, child.params);
                        return (
                            <li key={child.title}>
                                <Link
                                    href={route(child.routeName, child.params)}
                                    aria-current={childActive ? 'page' : undefined}
                                    className={cn(
                                        'text-body-md block rounded px-3 py-1.5 transition-colors duration-100',
                                        childActive
                                            ? 'bg-primary-soft text-primary font-semibold'
                                            : 'text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface',
                                    )}
                                >
                                    {child.title}
                                </Link>
                            </li>
                        );
                    })}
                </ul>
            </CollapsibleContent>
        </Collapsible>
    );
}

function NavSingle({ item }: { item: NavItem }) {
    const isActive = route().current(item.active);
    const Icon = item.icon;

    return (
        <Link
            href={route(item.routeName)}
            aria-current={isActive ? 'page' : undefined}
            className={cn(
                'text-label-lg flex items-center gap-3 rounded px-3 py-2 transition-colors duration-100',
                isActive ? 'bg-primary-soft text-primary' : 'text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface',
            )}
        >
            <Icon className="size-5" aria-hidden="true" />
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
                            {!last && <ChevronRight className="size-4 shrink-0" aria-hidden="true" />}
                        </li>
                    );
                })}
            </ol>
        </nav>
    );
}

function UserMenu() {
    const { auth } = usePage<AuthenticatedSharedData>().props;
    const getInitials = useInitials();

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <button
                    type="button"
                    className="hover:bg-surface-container-low focus-visible:ring-primary flex cursor-pointer items-center gap-2.5 rounded px-2 py-1.5 focus-visible:ring-2 focus-visible:outline-none"
                >
                    <span className="bg-secondary-container text-on-secondary-container text-label-md flex size-8 items-center justify-center rounded-full">
                        {getInitials(auth.user.name)}
                    </span>
                    <span className="hidden text-left sm:block">
                        <span className="text-title-sm text-on-surface block leading-none">{auth.user.name}</span>
                        <span className="text-body-sm text-on-surface-variant mt-0.5 block">{auth.user.role_label}</span>
                    </span>
                    <ChevronDown className="text-on-surface-variant size-4" aria-hidden="true" />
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
                        <UserRound className="mr-2 size-4" />
                        Akun saya
                    </Link>
                </DropdownMenuItem>
                <DropdownMenuSeparator />
                <DropdownMenuItem asChild>
                    <Link href={route('logout')} method="post" as="button" className="w-full cursor-pointer">
                        <LogOut className="mr-2 size-4" />
                        Keluar
                    </Link>
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
