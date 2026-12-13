import ConfirmDialog from '@/components/confirm-dialog';
import ClickableRow from '@/components/internal/clickable-row';
import ProductThumb from '@/components/internal/product/product-thumb';
import ExportMenu from '@/components/internal/report/export-menu';
import PageHeader from '@/components/page-header';
import Pagination from '@/components/pagination';
import SegmentedTabs from '@/components/segmented-tabs';
import StatCard from '@/components/stat-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { useListFilters } from '@/hooks/use-list-filters';
import InternalLayout from '@/layouts/internal-layout';
import { formatNumber, formatRupiah } from '@/lib/format';
import { type Paginated } from '@/types';
import { type ProductRow } from '@/types/product';
import { Head, Link, router } from '@inertiajs/react';
import { DotsThreeIcon, ImagesIcon, MagnifyingGlassIcon, PencilSimpleIcon, PlusIcon, PowerIcon, TrashIcon } from '@phosphor-icons/react';
import { type FormEventHandler, useState } from 'react';

interface Filters {
    cari: string;
    kategori: string;
    status: string;
}

interface Props {
    products: Paginated<ProductRow>;
    filters: Filters;
    categories: string[];
    summary: { total: number; active: number; allocated: number };
    canManage: boolean;
}

type PendingAction = { type: 'toggle' | 'delete'; product: ProductRow } | null;

export default function ProductIndex({ products, filters, categories, summary, canManage }: Props) {
    const { form, setFilter, setSearch, apply } = useListFilters<Filters>(route('internal.produk.index'), filters);
    const [pending, setPending] = useState<PendingAction>(null);
    const [processing, setProcessing] = useState(false);

    const submitSearch: FormEventHandler = (e) => {
        e.preventDefault();
        apply();
    };

    const runPending = () => {
        if (!pending) return;
        const options = {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => {
                setProcessing(false);
                setPending(null);
            },
        };

        if (pending.type === 'delete') {
            router.delete(route('internal.produk.destroy', pending.product.ulid), options);
        } else {
            router.patch(route('internal.produk.status', pending.product.ulid), {}, options);
        }
    };

    const hasFilters = Object.values(filters).some((value) => value !== '');
    const deactivating = pending?.type === 'toggle' && pending.product.is_active;

    return (
        <InternalLayout breadcrumbs={[{ title: 'Produk' }, { title: 'Master produk' }]}>
            <Head title="Master produk" />

            <PageHeader
                title="Master produk"
                description="Produk barter yang dapat dialokasikan ke kerja sama. Stok gudang tidak dikelola di sini."
                actions={
                    <>
                        <ExportMenu routeName="internal.produk.export" />
                        {canManage && (
                            <Button asChild>
                                <Link href={route('internal.produk.create')}>
                                    <PlusIcon />
                                    Tambah produk
                                </Link>
                            </Button>
                        )}
                    </>
                }
            />

            <div className="grid gap-4 sm:grid-cols-3">
                <StatCard label="Total produk" value={summary.total} />
                <StatCard label="Aktif" value={summary.active} hint="Dapat dipilih untuk alokasi" />
                <StatCard label="Pernah dialokasikan" value={summary.allocated} />
            </div>

            <section className="panel overflow-hidden">
                <div className="flex flex-col gap-3 p-4 md:p-5">
                    <SegmentedTabs
                        label="Status produk"
                        options={[
                            { value: '', label: 'Semua' },
                            { value: 'aktif', label: 'Aktif' },
                            { value: 'nonaktif', label: 'Nonaktif' },
                        ]}
                        value={form.status}
                        onChange={(v) => setFilter('status', v)}
                        className="self-start"
                    />
                </div>

                <form onSubmit={submitSearch} className="grid gap-3 px-4 pb-4 md:grid-cols-[1fr_220px] md:px-5">
                    <div>
                        <Label htmlFor="cari" className="sr-only">
                            Cari produk
                        </Label>
                        <div className="relative">
                            <MagnifyingGlassIcon
                                className="text-on-surface-variant absolute top-1/2 left-3 size-4 -translate-y-1/2"
                                aria-hidden="true"
                            />
                            <Input
                                id="cari"
                                type="search"
                                placeholder="Cari SKU, nama, kategori, atau status"
                                className="pl-9"
                                value={form.cari}
                                onChange={(e) => setSearch('cari', e.target.value)}
                            />
                        </div>
                    </div>
                    <div>
                        <Label htmlFor="kategori" className="sr-only">
                            Kategori
                        </Label>
                        <NativeSelect id="kategori" value={form.kategori} onChange={(e) => setFilter('kategori', e.target.value)}>
                            <option value="">Semua kategori</option>
                            {categories.map((category) => (
                                <option key={category} value={category}>
                                    {category}
                                </option>
                            ))}
                        </NativeSelect>
                    </div>
                </form>

                {products.data.length === 0 ? (
                    <div className="border-outline-variant border-t px-6 py-12 text-center">
                        <p className="text-title-md text-on-surface">{hasFilters ? 'Tidak ada produk yang cocok' : 'Belum ada produk'}</p>
                        <p className="text-body-md text-on-surface-variant mt-1">
                            {hasFilters
                                ? 'Ubah kata kunci atau filter pencarian.'
                                : canManage
                                  ? 'Tambahkan produk barter pertama.'
                                  : 'Data produk akan tampil di sini.'}
                        </p>
                    </div>
                ) : (
                    <>
                        <div className="hidden overflow-x-auto md:block">
                            <table className="w-full text-left">
                                <thead className="bg-surface-container-low/60 border-outline-variant border-y">
                                    <tr className="text-label-md text-on-surface-variant">
                                        <th scope="col" className="px-5 py-3.5">
                                            Produk
                                        </th>
                                        <th scope="col" className="px-5 py-3.5">
                                            Kategori
                                        </th>
                                        <th scope="col" className="px-5 py-3.5 text-right">
                                            Harga per pcs
                                        </th>
                                        <th scope="col" className="px-5 py-3.5 text-right">
                                            Dialokasikan
                                        </th>
                                        <th scope="col" className="px-5 py-3.5">
                                            Status
                                        </th>
                                        {canManage && (
                                            <th scope="col" className="px-5 py-3.5">
                                                <span className="sr-only">Aksi</span>
                                            </th>
                                        )}
                                    </tr>
                                </thead>
                                <tbody className="divide-outline-variant/60 divide-y">
                                    {products.data.map((product) => (
                                        <ClickableRow key={product.ulid} href={route('internal.produk.show', product.ulid)} className="text-body-md">
                                            <td className="px-5 py-3.5">
                                                <ProductIdentity product={product} />
                                            </td>
                                            <td className="text-on-surface px-5 py-3.5">{product.category ?? '—'}</td>
                                            <td className="text-on-surface tabular px-5 py-3.5 text-right whitespace-nowrap">
                                                {formatRupiah(product.reference_value)}
                                            </td>
                                            <td className="text-on-surface tabular px-5 py-3.5 text-right">
                                                {formatNumber(product.allocated_quantity)} unit
                                            </td>
                                            <td className="px-5 py-3.5">
                                                <Badge variant={product.is_active ? 'success' : 'neutral'} dot>
                                                    {product.is_active ? 'Aktif' : 'Nonaktif'}
                                                </Badge>
                                            </td>
                                            {canManage && (
                                                <td className="px-5 py-3.5 text-right">
                                                    <RowActions product={product} onAction={setPending} />
                                                </td>
                                            )}
                                        </ClickableRow>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <ul className="divide-outline-variant/60 border-outline-variant divide-y border-t md:hidden">
                            {products.data.map((product) => (
                                <li key={product.ulid} className="flex items-start justify-between gap-3 px-4 py-3.5">
                                    <div className="min-w-0">
                                        <ProductIdentity product={product} />
                                        <p className="text-body-sm text-on-surface-variant mt-1">
                                            {formatRupiah(product.reference_value)} · {formatNumber(product.allocated_quantity)} unit dialokasikan
                                        </p>
                                    </div>
                                    <div className="flex shrink-0 items-center gap-1">
                                        <Badge variant={product.is_active ? 'success' : 'neutral'} dot>
                                            {product.is_active ? 'Aktif' : 'Nonaktif'}
                                        </Badge>
                                        {canManage && <RowActions product={product} onAction={setPending} />}
                                    </div>
                                </li>
                            ))}
                        </ul>
                    </>
                )}

                <div className="border-outline-variant border-t px-5 py-3.5">
                    <Pagination meta={products} />
                </div>
            </section>

            <ConfirmDialog
                open={pending !== null}
                onOpenChange={(open) => !open && !processing && setPending(null)}
                processing={processing}
                destructive={pending?.type === 'delete' || deactivating}
                title={pending?.type === 'delete' ? 'Hapus produk?' : deactivating ? 'Nonaktifkan produk?' : 'Aktifkan produk?'}
                description={
                    pending?.type === 'delete' ? (
                        <>
                            <strong>{pending.product.name}</strong> akan dihapus permanen. Produk ini belum pernah dialokasikan.
                        </>
                    ) : deactivating ? (
                        <>
                            <strong>{pending?.product.name}</strong> tidak dapat dipilih untuk alokasi baru. Alokasi yang sudah ada tidak berubah.
                        </>
                    ) : (
                        <>
                            <strong>{pending?.product.name}</strong> dapat dipilih kembali untuk alokasi baru.
                        </>
                    )
                }
                confirmLabel={pending?.type === 'delete' ? 'Hapus' : deactivating ? 'Nonaktifkan' : 'Aktifkan'}
                onConfirm={runPending}
            />
        </InternalLayout>
    );
}

function ProductIdentity({ product }: { product: ProductRow }) {
    return (
        <Link href={route('internal.produk.show', product.ulid)} className="group pointer-coarse:min-h-11 flex min-w-0 items-center gap-3">
            <ProductThumb url={product.cover_url} />
            <div className="min-w-0">
                <p className="text-title-sm text-on-surface group-hover:text-primary truncate">{product.name}</p>
                <p className="text-body-sm text-on-surface-variant">
                    <span className="font-mono">{product.sku}</span>
                    {product.image_count > 1 && (
                        <span className="ml-1.5 inline-flex items-center gap-0.5 align-middle">
                            <ImagesIcon className="size-3.5" aria-hidden="true" />
                            {product.image_count}
                            <span className="sr-only"> gambar</span>
                        </span>
                    )}
                </p>
            </div>
        </Link>
    );
}

function RowActions({ product, onAction }: { product: ProductRow; onAction: (action: PendingAction) => void }) {
    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button variant="ghost" size="icon" aria-label={`Aksi untuk ${product.name}`}>
                    <DotsThreeIcon />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end">
                <DropdownMenuItem className="cursor-pointer" asChild>
                    <Link href={route('internal.produk.edit', product.ulid)}>
                        <PencilSimpleIcon className="mr-2 size-4" />
                        Ubah
                    </Link>
                </DropdownMenuItem>
                <DropdownMenuItem className="cursor-pointer" onSelect={() => onAction({ type: 'toggle', product })}>
                    <PowerIcon className="mr-2 size-4" />
                    {product.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                </DropdownMenuItem>
                {product.can_delete && (
                    <DropdownMenuItem className="text-error focus:text-error cursor-pointer" onSelect={() => onAction({ type: 'delete', product })}>
                        <TrashIcon className="mr-2 size-4" />
                        Hapus
                    </DropdownMenuItem>
                )}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
