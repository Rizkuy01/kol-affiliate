import SectionCard from '@/components/section-card';
import StatCard from '@/components/stat-card';
import { Button } from '@/components/ui/button';
import { useCan } from '@/hooks/use-can';
import InternalLayout from '@/layouts/internal-layout';
import { type AuthenticatedSharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    Check,
    CircleCheck,
    Contact,
    Database,
    Handshake,
    Layers,
    Megaphone,
    Package,
    Plus,
    Sparkles,
    UserRoundCheck,
    UserRoundSearch,
    Users,
    type LucideIcon,
} from 'lucide-react';

interface Props {
    /** Null jika pengguna tidak memiliki `talents.view`. */
    talentStats: { total: number; active: number; prospect: number; portal: number } | null;
}

const ROADMAP = [
    { label: 'Autentikasi & pengguna', done: true },
    { label: 'Master data', done: true },
    { label: 'Riwayat aktivitas', done: true },
    { label: 'Talent', done: true },
    { label: 'Campaign', done: true },
    { label: 'Kerja sama', done: true },
    { label: 'Produk & alokasi', done: true },
    { label: 'Pengiriman produk', done: true },
    { label: 'Konten', done: true },
    { label: 'Pembayaran', done: true },
    { label: 'Notifikasi', done: true },
    { label: 'Portal talent', done: true },
];

/**
 * Dashboard sesuai role (FR-DSH-01..05). Kartu ringkasan ditambah seiring
 * modul operasional selesai dikerjakan.
 */
export default function Dashboard({ talentStats }: Props) {
    const { auth } = usePage<AuthenticatedSharedData>().props;
    const can = useCan();
    const today = new Intl.DateTimeFormat('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }).format(new Date());

    return (
        <InternalLayout breadcrumbs={[{ title: 'Dashboard' }]}>
            <Head title="Dashboard" />

            <section className="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#0a8fb0] via-[#00708c] to-[#00536a] p-6 text-white shadow-[var(--shadow-raised)] md:p-8">
                <div className="pointer-events-none absolute -top-20 -right-10 size-64 rounded-full bg-white/10 blur-2xl" aria-hidden="true" />
                <div className="pointer-events-none absolute -bottom-24 left-1/3 size-56 rounded-full bg-[#7dd3e8]/25 blur-3xl" aria-hidden="true" />
                <div className="relative flex flex-col gap-5 md:flex-row md:items-end md:justify-between">
                    <div>
                        <p className="text-label-md inline-flex items-center gap-1.5 text-white/75">
                            <Sparkles className="size-3.5" aria-hidden="true" />
                            {today}
                        </p>
                        <h1 className="text-headline-lg mt-2">Halo, {auth.user.name}</h1>
                        <p className="text-body-lg mt-1 text-white/80">Anda masuk sebagai {auth.user.role_label}.</p>
                    </div>
                    {can('talents.manage') && (
                        <Button asChild className="text-primary-strong bg-white shadow-none hover:bg-white/90">
                            <Link href={route('internal.talent.create')}>
                                <Plus />
                                Tambah talent
                            </Link>
                        </Button>
                    )}
                </div>
            </section>

            {talentStats && (
                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <StatCard icon={Contact} label="Total talent" value={talentStats.total} tone="primary" />
                    <StatCard icon={CircleCheck} label="Talent aktif" value={talentStats.active} tone="emerald" />
                    <StatCard icon={UserRoundSearch} label="Prospek" value={talentStats.prospect} tone="amber" />
                    <StatCard icon={UserRoundCheck} label="Terhubung ke portal" value={talentStats.portal} tone="violet" />
                </div>
            )}

            <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
                <SectionCard title="Akses cepat" icon={Layers} tone="sky" description="Menu yang sering dipakai.">
                    <div className="grid gap-3 sm:grid-cols-2">
                        {can('talents.view') && (
                            <QuickLink
                                href={route('internal.talent.index')}
                                icon={Contact}
                                title="Data talent"
                                text="Cari dan kelola KOL & affiliate."
                            />
                        )}
                        {can('campaigns.view') && (
                            <QuickLink
                                href={route('internal.campaign.index')}
                                icon={Megaphone}
                                title="Campaign"
                                text="Periode, tujuan, dan PIC campaign."
                            />
                        )}
                        {can('collaborations.view') && (
                            <QuickLink
                                href={route('internal.collaboration.index')}
                                icon={Handshake}
                                title="Kerja sama"
                                text="Kesepakatan, dokumen, dan status kerja sama."
                            />
                        )}
                        {can('products.view') && (
                            <QuickLink
                                href={route('internal.produk.index')}
                                icon={Package}
                                title="Produk"
                                text="Master produk barter dan rekap alokasinya."
                            />
                        )}
                        {can('master.view') && (
                            <QuickLink
                                href={route('internal.pengaturan.master.home')}
                                icon={Database}
                                title="Master data"
                                text="Platform, niche, ekspedisi, dan lainnya."
                            />
                        )}
                        {can('users.manage') && (
                            <QuickLink
                                href={route('internal.pengaturan.pengguna.index')}
                                icon={Users}
                                title="Pengguna"
                                text="Kelola akun tim internal dan role."
                            />
                        )}
                    </div>
                </SectionCard>

                <SectionCard title="Progres modul" icon={Sparkles} tone="violet" description="Ringkasan bertambah seiring modul tersedia.">
                    <ol className="flex flex-col gap-2.5">
                        {ROADMAP.map((item) => (
                            <li key={item.label} className="text-body-md flex items-center gap-2.5">
                                {item.done ? (
                                    <span
                                        className="bg-emerald-soft text-on-emerald-soft inline-flex size-5 items-center justify-center rounded-full"
                                        aria-hidden="true"
                                    >
                                        <Check className="size-3" strokeWidth={3} />
                                    </span>
                                ) : (
                                    <span className="border-outline-input inline-flex size-5 rounded-full border border-dashed" aria-hidden="true" />
                                )}
                                <span className={item.done ? 'text-on-surface' : 'text-on-surface-variant'}>{item.label}</span>
                                <span className="sr-only">{item.done ? '(selesai)' : '(belum tersedia)'}</span>
                            </li>
                        ))}
                    </ol>
                </SectionCard>
            </div>
        </InternalLayout>
    );
}

function QuickLink({ href, icon: Icon, title, text }: { href: string; icon: LucideIcon; title: string; text: string }) {
    return (
        <Link
            href={href}
            className="group border-outline-variant hover:border-primary/30 hover:bg-primary-soft/40 flex items-start gap-3 rounded-xl border p-4 transition-colors"
        >
            <span className="bg-surface-container-low text-primary inline-flex size-9 shrink-0 items-center justify-center rounded-lg">
                <Icon className="size-[18px]" aria-hidden="true" />
            </span>
            <span className="min-w-0 flex-1">
                <span className="text-title-sm text-on-surface block">{title}</span>
                <span className="text-body-sm text-on-surface-variant block">{text}</span>
            </span>
            <ArrowRight
                className="text-outline group-hover:text-primary mt-1 size-4 shrink-0 transition-transform group-hover:translate-x-0.5"
                aria-hidden="true"
            />
        </Link>
    );
}
