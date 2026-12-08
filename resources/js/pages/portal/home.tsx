import PortalLayout from '@/layouts/portal-layout';
import { Head } from '@inertiajs/react';
import { Handshake, ShieldCheck } from 'lucide-react';

interface Props {
    talentName: string;
}

/** Beranda Portal Talent (FR-PTL-01). Kartu ringkas ditambahkan bersama modul Portal. */
export default function PortalHome({ talentName }: Props) {
    return (
        <PortalLayout title="Beranda">
            <Head title="Beranda" />

            <section className="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#0a8fb0] via-[#00708c] to-[#00536a] p-5 text-white shadow-[var(--shadow-raised)]">
                <div className="pointer-events-none absolute -top-16 -right-12 size-48 rounded-full bg-white/10 blur-2xl" aria-hidden="true" />
                <p className="text-label-md relative text-white/75">Portal Talent</p>
                <h1 className="text-headline-md relative mt-1">Halo, {talentName}</h1>
                <p className="text-body-md relative mt-1 text-white/80">Selamat datang di portal talent.</p>
            </section>

            <section className="panel flex items-start gap-3 p-5">
                <span className="bg-emerald-soft text-on-emerald-soft flex size-10 shrink-0 items-center justify-center rounded-xl">
                    <Handshake className="size-5" aria-hidden="true" />
                </span>
                <div>
                    <h2 className="text-title-md text-on-surface">Belum ada kerja sama</h2>
                    <p className="text-body-md text-on-surface-variant mt-1">
                        Kerja sama, pengiriman produk, kewajiban konten, dan status pembayaran Anda akan tampil di sini.
                    </p>
                </div>
            </section>

            {/* FR-PTL-10: Pemberitahuan Privasi dapat dibuka kapan saja. */}
            <a href={route('privacy')} className="text-body-md text-primary inline-flex items-center gap-1.5 self-start hover:underline">
                <ShieldCheck className="size-4" aria-hidden="true" />
                Pemberitahuan Privasi
            </a>
        </PortalLayout>
    );
}
