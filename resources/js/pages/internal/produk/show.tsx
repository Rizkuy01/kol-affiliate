import ConfirmDialog from '@/components/confirm-dialog';
import ActivityTimeline from '@/components/internal/activity-timeline';
import ClickableRow from '@/components/internal/clickable-row';
import ProductImageFrame from '@/components/internal/product/product-image-frame';
import Pagination from '@/components/pagination';
import SectionCard from '@/components/section-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogTitle } from '@/components/ui/dialog';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import InternalLayout from '@/layouts/internal-layout';
import { formatNumber, formatRupiah } from '@/lib/format';
import { cn } from '@/lib/utils';
import { type ActivityEntry, type Paginated } from '@/types';
import { type CollaborationStatusValue } from '@/types/collaboration';
import { type ProductDetail } from '@/types/product';
import { type BadgeVariant } from '@/types/talent';
import { Head, Link, router } from '@inertiajs/react';
import { Boxes, ChevronLeft, ChevronRight, Ellipsis, FileText, FlaskConical, Handshake, History, Pencil, Power, Trash2 } from 'lucide-react';
import { useEffect, useState, type ReactNode } from 'react';

interface AllocationRow {
    ulid: string;
    quantity: number;
    unit_value: number;
    total_value: number;
    collaboration: {
        ulid: string;
        reference_no: string;
        talent: string | null;
        campaign: string | null;
        status: { value: CollaborationStatusValue; label: string; badge: BadgeVariant };
    };
}

interface Props {
    product: ProductDetail;
    allocations: Paginated<AllocationRow>;
    summary: { quantity: number; total_value: number; collaborations: number };
    activities: ActivityEntry[] | null;
    can: { update: boolean; delete: boolean };
}

type PendingAction = 'toggle' | 'delete' | null;

export default function ProductShow({ product, allocations, summary, activities, can }: Props) {
    const [pending, setPending] = useState<PendingAction>(null);
    const [processing, setProcessing] = useState(false);

    const runPending = () => {
        const options = {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => {
                setProcessing(false);
                setPending(null);
            },
        };

        if (pending === 'delete') {
            router.delete(route('internal.produk.destroy', product.ulid), options);
        } else if (pending === 'toggle') {
            router.patch(route('internal.produk.status', product.ulid), {}, options);
        }
    };

    return (
        <InternalLayout breadcrumbs={[{ title: 'Produk', href: route('internal.produk.index') }, { title: product.sku }]}>
            <Head title={product.name} />

            <section className="panel overflow-hidden">
                <div className="grid gap-6 p-5 md:p-6 lg:grid-cols-[minmax(0,420px)_1fr]">
                    <Gallery product={product} />

                    <div className="flex min-w-0 flex-col gap-5">
                        <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                            <div className="min-w-0">
                                <p className="text-label-md text-on-surface-variant font-mono">{product.sku}</p>
                                <h1 className="text-headline-md md:text-headline-lg text-on-surface">{product.name}</h1>
                                <div className="mt-1.5 flex flex-wrap items-center gap-2">
                                    <Badge variant={product.is_active ? 'success' : 'neutral'} dot>
                                        {product.is_active ? 'Aktif' : 'Nonaktif'}
                                    </Badge>
                                    {product.category && <Badge variant="secondary">{product.category}</Badge>}
                                </div>
                            </div>

                            {can.update && (
                                <div className="flex shrink-0 gap-2">
                                    <Button variant="outline" asChild>
                                        <Link href={route('internal.produk.edit', product.ulid)}>
                                            <Pencil />
                                            Ubah
                                        </Link>
                                    </Button>
                                    <DropdownMenu>
                                        <DropdownMenuTrigger asChild>
                                            <Button variant="outline" size="icon" aria-label="Aksi lainnya">
                                                <Ellipsis />
                                            </Button>
                                        </DropdownMenuTrigger>
                                        <DropdownMenuContent align="end">
                                            <DropdownMenuItem className="cursor-pointer" onSelect={() => setPending('toggle')}>
                                                <Power className="mr-2 size-4" />
                                                {product.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                                            </DropdownMenuItem>
                                            {can.delete && (
                                                <DropdownMenuItem
                                                    className="text-error focus:text-error cursor-pointer"
                                                    onSelect={() => setPending('delete')}
                                                >
                                                    <Trash2 className="mr-2 size-4" />
                                                    Hapus produk
                                                </DropdownMenuItem>
                                            )}
                                        </DropdownMenuContent>
                                    </DropdownMenu>
                                </div>
                            )}
                        </div>

                        <div className="bg-surface-container-low/70 rounded-xl px-4 py-3">
                            <p className="text-label-md text-on-surface-variant">Harga per pcs</p>
                            <p className="font-heading text-on-surface tabular mt-0.5 text-[26px] leading-tight font-bold">
                                {formatRupiah(product.reference_value)}
                            </p>
                            <p className="text-body-sm text-on-surface-variant mt-0.5">Nilai awal barter saat produk dialokasikan ke kerja sama.</p>
                        </div>

                        <dl className="grid gap-3 sm:grid-cols-3">
                            <Metric label="Unit dialokasikan" value={formatNumber(summary.quantity)} />
                            <Metric label="Nilai barter" value={formatRupiah(summary.total_value)} />
                            <Metric label="Kerja sama" value={formatNumber(summary.collaborations)} />
                        </dl>
                        <p className="text-body-sm text-on-surface-variant -mt-2">Tidak termasuk kerja sama yang dibatalkan.</p>
                    </div>
                </div>
            </section>

            <div className="grid items-start gap-6 lg:grid-cols-2">
                <SectionCard title="Deskripsi" icon={FileText} tone="violet">
                    <TextBlock>{product.description}</TextBlock>
                </SectionCard>
                <SectionCard title="Komposisi" icon={FlaskConical} tone="emerald">
                    <TextBlock>{product.composition}</TextBlock>
                </SectionCard>
            </div>

            <SectionCard title="Dialokasikan ke kerja sama" icon={Handshake} tone="primary">
                {allocations.total === 0 ? (
                    <div className="border-outline-variant text-on-surface-variant rounded-xl border border-dashed px-4 py-8 text-center">
                        <p className="text-body-md">Produk ini belum dialokasikan ke kerja sama mana pun.</p>
                    </div>
                ) : (
                    <div className="border-outline-variant overflow-hidden rounded-xl border">
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[640px] text-left">
                                <thead className="bg-surface-container-low/60 border-outline-variant border-b">
                                    <tr className="text-label-sm text-outline tracking-wider uppercase">
                                        <th scope="col" className="px-4 py-3">
                                            Kerja sama
                                        </th>
                                        <th scope="col" className="px-4 py-3">
                                            Status
                                        </th>
                                        <th scope="col" className="px-4 py-3 text-right">
                                            Jumlah
                                        </th>
                                        <th scope="col" className="px-4 py-3 text-right">
                                            Nilai per unit
                                        </th>
                                        <th scope="col" className="px-4 py-3 text-right">
                                            Total
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-outline-variant/60 divide-y">
                                    {allocations.data.map((allocation) => (
                                        <ClickableRow
                                            key={allocation.ulid}
                                            href={route('internal.collaboration.show', allocation.collaboration.ulid)}
                                            className="text-body-md"
                                        >
                                            <td className="px-4 py-3">
                                                <Link
                                                    href={route('internal.collaboration.show', allocation.collaboration.ulid)}
                                                    className="group block min-w-0"
                                                >
                                                    <span className="text-title-sm text-on-surface group-hover:text-primary block">
                                                        {allocation.collaboration.talent ?? '—'}
                                                    </span>
                                                    <span className="text-body-sm text-on-surface-variant">
                                                        <span className="font-mono">{allocation.collaboration.reference_no}</span> ·{' '}
                                                        {allocation.collaboration.campaign ?? 'Tanpa campaign'}
                                                    </span>
                                                </Link>
                                            </td>
                                            <td className="px-4 py-3">
                                                <Badge variant={allocation.collaboration.status.badge} dot>
                                                    {allocation.collaboration.status.label}
                                                </Badge>
                                            </td>
                                            <td className="text-on-surface tabular px-4 py-3 text-right">{formatNumber(allocation.quantity)}</td>
                                            <td className="text-on-surface tabular px-4 py-3 text-right whitespace-nowrap">
                                                {formatRupiah(allocation.unit_value)}
                                            </td>
                                            <td className="text-on-surface tabular px-4 py-3 text-right font-semibold whitespace-nowrap">
                                                {formatRupiah(allocation.total_value)}
                                            </td>
                                        </ClickableRow>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>
                )}
                {/* Pilihan per halaman terkecil 10: di bawah itu paginasi hanya menambah keramaian. */}
                {allocations.total > 10 && (
                    <div className="mt-4">
                        <Pagination meta={allocations} />
                    </div>
                )}
            </SectionCard>

            {activities && (
                <SectionCard title="Riwayat" icon={History} tone="sky">
                    <ActivityTimeline activities={activities} />
                </SectionCard>
            )}

            <ConfirmDialog
                open={pending !== null}
                onOpenChange={(open) => !open && !processing && setPending(null)}
                processing={processing}
                destructive={pending === 'delete' || (pending === 'toggle' && product.is_active)}
                title={pending === 'delete' ? 'Hapus produk?' : product.is_active ? 'Nonaktifkan produk?' : 'Aktifkan produk?'}
                description={
                    pending === 'delete' ? (
                        <>
                            <strong>{product.name}</strong> beserta semua gambarnya akan dihapus permanen.
                        </>
                    ) : product.is_active ? (
                        <>
                            <strong>{product.name}</strong> tidak dapat dipilih untuk alokasi baru. Alokasi yang sudah ada tidak berubah.
                        </>
                    ) : (
                        <>
                            <strong>{product.name}</strong> dapat dipilih kembali untuk alokasi baru.
                        </>
                    )
                }
                confirmLabel={pending === 'delete' ? 'Hapus' : product.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                onConfirm={runPending}
            />
        </InternalLayout>
    );
}

/** Gambar utama besar, thumbnail di bawahnya, dan tampilan layar penuh. */
function Gallery({ product }: { product: ProductDetail }) {
    const images = product.images;
    const [active, setActive] = useState(0);
    const [zoomed, setZoomed] = useState(false);
    const current = images[Math.min(active, images.length - 1)];

    useEffect(() => setActive(0), [images.length]);

    if (!current) {
        return (
            <div className="bg-surface-container-low text-on-surface-variant flex aspect-square flex-col items-center justify-center gap-2 rounded-2xl">
                <Boxes className="size-10" aria-hidden="true" />
                <p className="text-body-md">Belum ada gambar</p>
            </div>
        );
    }

    const step = (delta: number) => setActive((index) => (index + delta + images.length) % images.length);

    return (
        <div className="flex min-w-0 flex-col gap-3">
            <button
                type="button"
                onClick={() => setZoomed(true)}
                className="border-outline-variant focus-visible:ring-primary relative aspect-square cursor-zoom-in overflow-hidden rounded-2xl border focus-visible:ring-2 focus-visible:outline-none"
                aria-label={`Perbesar gambar ${active + 1} dari ${images.length}`}
            >
                <ProductImageFrame src={current.url} alt={`${product.name}, gambar ${active + 1}`} className="size-full" />
                {images.length > 1 && (
                    <span className="text-label-sm absolute right-3 bottom-3 rounded-full bg-black/55 px-2 py-0.5 text-white">
                        {active + 1}/{images.length}
                    </span>
                )}
            </button>

            {images.length > 1 && (
                <ul className="flex gap-2 overflow-x-auto pb-1" aria-label="Gambar produk">
                    {images.map((image, index) => (
                        <li key={image.ulid} className="shrink-0">
                            <button
                                type="button"
                                onClick={() => setActive(index)}
                                aria-label={`Tampilkan gambar ${index + 1}`}
                                aria-current={index === active}
                                className={cn(
                                    'focus-visible:ring-primary border-outline-variant block size-16 cursor-pointer overflow-hidden rounded-lg border ring-2 ring-transparent transition focus-visible:outline-none',
                                    index === active ? 'ring-primary border-transparent' : 'opacity-75 hover:opacity-100',
                                )}
                            >
                                <ProductImageFrame src={image.url} alt="" backdrop={false} className="size-full" />
                            </button>
                        </li>
                    ))}
                </ul>
            )}

            <Dialog open={zoomed} onOpenChange={setZoomed}>
                <DialogContent
                    className="max-w-[min(92vw,1100px)] border-none bg-transparent p-0 shadow-none sm:max-w-[min(92vw,1100px)]"
                    onKeyDown={(e) => {
                        if (e.key === 'ArrowRight') step(1);
                        if (e.key === 'ArrowLeft') step(-1);
                    }}
                >
                    <DialogTitle className="sr-only">{product.name}</DialogTitle>
                    <DialogDescription className="sr-only">
                        Gambar {active + 1} dari {images.length}. Gunakan tombol panah untuk berpindah gambar.
                    </DialogDescription>
                    <div className="relative flex items-center justify-center">
                        <img
                            src={current.url}
                            alt={`${product.name}, gambar ${active + 1}`}
                            className="max-h-[85vh] w-auto rounded-xl object-contain"
                        />
                        {images.length > 1 && (
                            <>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="icon"
                                    className="absolute left-2 rounded-full"
                                    aria-label="Gambar sebelumnya"
                                    onClick={() => step(-1)}
                                >
                                    <ChevronLeft />
                                </Button>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="icon"
                                    className="absolute right-2 rounded-full"
                                    aria-label="Gambar berikutnya"
                                    onClick={() => step(1)}
                                >
                                    <ChevronRight />
                                </Button>
                            </>
                        )}
                    </div>
                </DialogContent>
            </Dialog>
        </div>
    );
}

function Metric({ label, value }: { label: string; value: string }) {
    return (
        <div className="border-outline-variant rounded-xl border px-4 py-3">
            <dt className="text-label-md text-on-surface-variant">{label}</dt>
            <dd className="font-heading text-on-surface tabular mt-1 text-[18px] leading-tight font-bold">{value}</dd>
        </div>
    );
}

function TextBlock({ children }: { children: ReactNode }) {
    return children ? (
        <p className="text-body-md text-on-surface whitespace-pre-line">{children}</p>
    ) : (
        <p className="text-body-md text-on-surface-variant">Belum diisi.</p>
    );
}
