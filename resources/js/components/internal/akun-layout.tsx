import PageHeader from '@/components/page-header';
import InternalLayout from '@/layouts/internal-layout';
import { cn } from '@/lib/utils';
import { Link } from '@inertiajs/react';
import { type ReactNode } from 'react';

const tabs = [
    { title: 'Profil', routeName: 'internal.akun.edit' },
    { title: 'Password', routeName: 'internal.akun.password.edit' },
];

/** Kerangka halaman "Akun saya" (`/app/akun`) dengan tab Profil dan Password. */
export default function AkunLayout({ children, section }: { children: ReactNode; section: string }) {
    return (
        <InternalLayout breadcrumbs={[{ title: 'Akun saya', href: route('internal.akun.edit') }, { title: section }]}>
            <PageHeader title="Akun saya" description="Kelola profil dan password Anda." />

            <div className="border-outline-variant flex gap-1 border-b" role="tablist" aria-label="Pengaturan akun">
                {tabs.map((tab) => {
                    const active = route().current(tab.routeName);
                    return (
                        <Link
                            key={tab.routeName}
                            href={route(tab.routeName)}
                            role="tab"
                            aria-selected={active}
                            className={cn(
                                'text-label-lg -mb-px border-b-2 px-4 py-2.5 transition-colors duration-100',
                                active ? 'border-primary text-primary' : 'text-on-surface-variant hover:text-on-surface border-transparent',
                            )}
                        >
                            {tab.title}
                        </Link>
                    );
                })}
            </div>

            <section className="bg-surface-container-lowest border-outline-variant max-w-2xl rounded-lg border p-6">{children}</section>
        </InternalLayout>
    );
}
