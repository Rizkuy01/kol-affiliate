import DeliverableCard from '@/components/portal/deliverable-card';
import { PortalSection } from '@/components/portal/portal-ui';
import ShipmentCard from '@/components/portal/shipment-card';
import PortalLayout from '@/layouts/portal-layout';
import { formatDate, formatRupiah } from '@/lib/format';
import { type PortalDeliverable, type PortalShipment } from '@/types/portal';
import { Head, Link } from '@inertiajs/react';
import { ChevronRight, Handshake, ShieldCheck, Video, Wallet } from 'lucide-react';

interface Props {
    talentName: string;
    activeCollaborations: number;
    shipments: PortalShipment[];
    deliverables: PortalDeliverable[];
    deliverableCounts: { todo: number; revision: number; overdue: number };
    payment: {
        outstanding: number;
        last_paid: { name: string; amount: number; paid_at: string | null; campaign: string | null; reference_no: string } | null;
    };
}

/** Beranda Portal Talent (FR-PTL-01): yang perlu perhatian talent hari ini. */
export default function PortalHome({ talentName, activeCollaborations, shipments, deliverables, deliverableCounts, payment }: Props) {
    const firstName = talentName.split(' ')[0];

    return (
        <PortalLayout title="Beranda">
            <Head title="Beranda" />

            <section className="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#0a8fb0] via-[#00708c] to-[#00536a] p-5 text-white shadow-[var(--shadow-raised)]">
                <div className="pointer-events-none absolute -top-16 -right-12 size-48 rounded-full bg-white/10 blur-2xl" aria-hidden="true" />
                <p className="text-label-md relative text-white/75">Portal Talent</p>
                <h1 className="text-headline-md relative mt-1">Halo, {firstName}</h1>
                <p className="text-body-md relative mt-1 text-white/85">
                    {deliverableCounts.todo > 0
                        ? `Ada ${deliverableCounts.todo} konten yang perlu Anda kerjakan.`
                        : activeCollaborations > 0
                          ? 'Semua konten sudah beres. Terima kasih!'
                          : 'Kerja sama baru akan tampil di sini.'}
                </p>
            </section>

            <div className="grid grid-cols-3 gap-2.5">
                <QuickStat href={route('portal.kerja-sama')} icon={Handshake} value={activeCollaborations} label="Kerja sama aktif" />
                <QuickStat
                    href={route('portal.konten')}
                    icon={Video}
                    value={deliverableCounts.todo}
                    label={deliverableCounts.overdue > 0 ? `${deliverableCounts.overdue} terlambat` : 'Konten dikerjakan'}
                    alert={deliverableCounts.overdue > 0}
                />
                <QuickStat
                    href={route('portal.pembayaran')}
                    icon={Wallet}
                    value={payment.outstanding > 0 ? compactRupiah(payment.outstanding) : '—'}
                    label="Belum dibayar"
                />
            </div>

            {shipments.length > 0 && (
                <PortalSection title="Paket dalam perjalanan">
                    <div className="flex flex-col gap-3">
                        {shipments.map((shipment) => (
                            <ShipmentCard key={shipment.ulid} shipment={shipment} showCampaign />
                        ))}
                    </div>
                </PortalSection>
            )}

            <PortalSection title="Konten terdekat" action={{ label: 'Semua konten', href: route('portal.konten') }}>
                {deliverables.length === 0 ? (
                    <p className="panel text-body-md text-on-surface-variant px-4 py-6 text-center">Tidak ada konten yang perlu dikerjakan.</p>
                ) : (
                    <div className="flex flex-col gap-3">
                        {deliverables.map((deliverable) => (
                            <DeliverableCard key={deliverable.ulid} deliverable={deliverable} />
                        ))}
                    </div>
                )}
            </PortalSection>

            <PortalSection title="Pembayaran terakhir" action={{ label: 'Semua pembayaran', href: route('portal.pembayaran') }}>
                {payment.last_paid ? (
                    <Link href={route('portal.pembayaran')} className="panel active:bg-surface-container-low flex items-center gap-3 p-4">
                        <span
                            className="bg-emerald-soft text-on-emerald-soft flex size-10 shrink-0 items-center justify-center rounded-xl"
                            aria-hidden="true"
                        >
                            <Wallet className="size-5" />
                        </span>
                        <div className="min-w-0 flex-1">
                            <p className="text-title-sm text-on-surface tabular">{formatRupiah(payment.last_paid.amount)}</p>
                            <p className="text-body-sm text-on-surface-variant truncate">
                                {payment.last_paid.name} · {payment.last_paid.campaign ?? payment.last_paid.reference_no}
                            </p>
                            <p className="text-body-sm text-success">Dibayar {formatDate(payment.last_paid.paid_at)}</p>
                        </div>
                        <ChevronRight className="text-on-surface-variant size-5 shrink-0" aria-hidden="true" />
                    </Link>
                ) : (
                    <p className="panel text-body-md text-on-surface-variant px-4 py-6 text-center">Belum ada pembayaran.</p>
                )}
            </PortalSection>

            {/* FR-PTL-10: Pemberitahuan Privasi dapat dibuka kapan saja. */}
            <a href={route('privacy')} className="text-body-md text-primary inline-flex min-h-11 items-center gap-1.5 self-start px-1">
                <ShieldCheck className="size-4" aria-hidden="true" />
                Pemberitahuan Privasi
            </a>
        </PortalLayout>
    );
}

/** "Rp1,5 jt" agar muat di kartu kecil. */
function compactRupiah(value: number): string {
    if (value >= 1_000_000) return `Rp${(value / 1_000_000).toLocaleString('id-ID', { maximumFractionDigits: 1 })} jt`;
    if (value >= 1_000) return `Rp${Math.round(value / 1_000)} rb`;
    return formatRupiah(value);
}

function QuickStat({
    href,
    icon: Icon,
    value,
    label,
    alert = false,
}: {
    href: string;
    icon: typeof Handshake;
    value: number | string;
    label: string;
    alert?: boolean;
}) {
    return (
        <Link href={href} className="panel active:bg-surface-container-low flex min-h-24 flex-col justify-between gap-2 p-3">
            <Icon className="text-primary size-5" aria-hidden="true" />
            <div>
                <p className="text-title-md text-on-surface tabular leading-tight font-semibold">{value}</p>
                <p className={alert ? 'text-label-sm text-error' : 'text-label-sm text-on-surface-variant'}>{label}</p>
            </div>
        </Link>
    );
}
