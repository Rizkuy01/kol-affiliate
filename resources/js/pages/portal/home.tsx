import PortalLayout from '@/layouts/portal-layout';
import { type AuthenticatedSharedData } from '@/types';
import { Head, usePage } from '@inertiajs/react';
import { Handshake } from 'lucide-react';

/** Beranda Portal Talent (FR-PTL-01). Kartu ringkas ditambahkan bersama modul Portal. */
export default function PortalHome() {
    const { auth } = usePage<AuthenticatedSharedData>().props;

    return (
        <PortalLayout title="Beranda">
            <Head title="Beranda" />

            <div>
                <h1 className="text-headline-md text-on-surface">Halo, {auth.user.name}</h1>
                <p className="text-body-md text-on-surface-variant mt-1">Selamat datang di portal talent.</p>
            </div>

            <section className="bg-surface-container-lowest border-outline-variant flex items-start gap-3 rounded-lg border p-4">
                <span className="bg-primary-soft text-primary flex size-10 shrink-0 items-center justify-center rounded-md">
                    <Handshake className="size-5" aria-hidden="true" />
                </span>
                <div>
                    <h2 className="text-title-md text-on-surface">Belum ada kerja sama</h2>
                    <p className="text-body-md text-on-surface-variant mt-1">
                        Kerja sama, pengiriman produk, kewajiban konten, dan status pembayaran Anda akan tampil di sini.
                    </p>
                </div>
            </section>
        </PortalLayout>
    );
}
