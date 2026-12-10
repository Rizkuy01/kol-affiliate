import ConfirmDialog from '@/components/confirm-dialog';
import InputError from '@/components/input-error';
import ClickableRow from '@/components/internal/clickable-row';
import ProductThumb from '@/components/internal/product/product-thumb';
import SectionCard from '@/components/section-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { Textarea } from '@/components/ui/textarea';
import { formatNumber, formatRupiah } from '@/lib/format';
import { type Collaboration } from '@/types/collaboration';
import { type ProductAllocation, type ProductOption } from '@/types/product';
import { Link, router, useForm } from '@inertiajs/react';
import { LoaderCircle, Package, Pencil, Plus, Trash2 } from 'lucide-react';
import { type FormEventHandler, useEffect, useState } from 'react';

interface Props {
    collaboration: Collaboration;
    allocations: ProductAllocation[];
    productOptions: ProductOption[];
    canManage: boolean;
}

/** Tab Produk: alokasi produk barter ke kerja sama (FR-PRD-02..04). */
export default function ProductsTab({ collaboration, allocations, productOptions, canManage }: Props) {
    const [dialog, setDialog] = useState<{ allocation: ProductAllocation | null } | null>(null);
    const [deleting, setDeleting] = useState<ProductAllocation | null>(null);
    const [processing, setProcessing] = useState(false);

    const totalQuantity = allocations.reduce((sum, a) => sum + a.quantity, 0);
    const totalValue = allocations.reduce((sum, a) => sum + a.total_value, 0);

    const destroy = () => {
        if (!deleting) return;
        router.delete(route('internal.collaboration.produk.destroy', [collaboration.ulid, deleting.ulid]), {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => {
                setProcessing(false);
                setDeleting(null);
            },
        });
    };

    return (
        <SectionCard
            title="Produk"
            icon={Package}
            tone="primary"
            description="Produk barter untuk talent. Nilai per unit tersimpan saat dialokasikan dan tidak ikut berubah bila harga produk berubah."
            action={
                canManage && (
                    <Button size="sm" onClick={() => setDialog({ allocation: null })} disabled={productOptions.length === 0}>
                        <Plus />
                        Tambah produk
                    </Button>
                )
            }
        >
            {allocations.length === 0 ? (
                <div className="border-outline-variant text-on-surface-variant rounded-xl border border-dashed px-4 py-10 text-center">
                    <p className="text-body-md">Belum ada produk yang dialokasikan.</p>
                    {canManage && productOptions.length === 0 && (
                        <p className="text-body-sm mt-1">
                            Belum ada produk aktif.{' '}
                            <Link href={route('internal.produk.index')} className="text-primary hover:underline">
                                Tambah di master produk
                            </Link>
                            .
                        </p>
                    )}
                </div>
            ) : (
                <div className="border-outline-variant overflow-hidden rounded-xl border">
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[620px] text-left">
                            <thead className="bg-surface-container-low/60 border-outline-variant border-b">
                                <tr className="text-label-sm text-outline tracking-wider uppercase">
                                    <th scope="col" className="px-4 py-3">
                                        Produk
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
                                    {canManage && (
                                        <th scope="col" className="px-4 py-3">
                                            <span className="sr-only">Aksi</span>
                                        </th>
                                    )}
                                </tr>
                            </thead>
                            <tbody className="divide-outline-variant/60 divide-y">
                                {allocations.map((allocation) => (
                                    <ClickableRow
                                        key={allocation.ulid}
                                        href={route('internal.produk.show', allocation.product.ulid)}
                                        className="text-body-md align-top"
                                    >
                                        <td className="px-4 py-3">
                                            <div className="flex min-w-0 items-start gap-3">
                                                <ProductThumb url={allocation.product.cover_url} className="mt-0.5" />
                                                <div className="min-w-0">
                                                    <Link
                                                        href={route('internal.produk.show', allocation.product.ulid)}
                                                        className="text-title-sm text-on-surface hover:text-primary"
                                                    >
                                                        {allocation.product.name}
                                                    </Link>
                                                    <p className="text-body-sm text-on-surface-variant">
                                                        <span className="font-mono">{allocation.product.sku}</span>
                                                        {allocation.product.category && <> · {allocation.product.category}</>}
                                                    </p>
                                                    {!allocation.product.is_active && (
                                                        <Badge variant="neutral" className="mt-1">
                                                            Produk nonaktif
                                                        </Badge>
                                                    )}
                                                    {allocation.notes && (
                                                        <p className="text-body-sm text-on-surface mt-1 whitespace-pre-line">{allocation.notes}</p>
                                                    )}
                                                </div>
                                            </div>
                                        </td>
                                        <td className="text-on-surface tabular px-4 py-3 text-right">
                                            {formatNumber(allocation.quantity)}
                                            {allocation.shipped_quantity > 0 && (
                                                <span className="text-body-sm text-on-surface-variant block">
                                                    {formatNumber(allocation.shipped_quantity)} terkirim
                                                </span>
                                            )}
                                        </td>
                                        <td className="text-on-surface tabular px-4 py-3 text-right whitespace-nowrap">
                                            {formatRupiah(allocation.unit_value)}
                                        </td>
                                        <td className="text-on-surface tabular px-4 py-3 text-right font-semibold whitespace-nowrap">
                                            {formatRupiah(allocation.total_value)}
                                        </td>
                                        {canManage && (
                                            <td className="px-4 py-2.5 text-right whitespace-nowrap">
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    aria-label={`Ubah ${allocation.product.name}`}
                                                    onClick={() => setDialog({ allocation })}
                                                >
                                                    <Pencil />
                                                </Button>
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    className="text-error"
                                                    aria-label={`Hapus ${allocation.product.name}`}
                                                    disabled={allocation.shipped_quantity > 0}
                                                    title={allocation.shipped_quantity > 0 ? 'Sudah masuk pengiriman' : undefined}
                                                    onClick={() => setDeleting(allocation)}
                                                >
                                                    <Trash2 />
                                                </Button>
                                            </td>
                                        )}
                                    </ClickableRow>
                                ))}
                            </tbody>
                            <tfoot className="bg-surface-container-low/60 border-outline-variant border-t">
                                <tr className="text-body-md">
                                    <th scope="row" className="text-title-sm text-on-surface px-4 py-3">
                                        Total nilai barter
                                    </th>
                                    <td className="text-on-surface tabular px-4 py-3 text-right font-semibold">{formatNumber(totalQuantity)}</td>
                                    <td />
                                    <td className="text-on-surface tabular px-4 py-3 text-right font-bold whitespace-nowrap">
                                        {formatRupiah(totalValue)}
                                    </td>
                                    {canManage && <td />}
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            )}

            <AllocationDialog
                collaboration={collaboration}
                allocation={dialog?.allocation ?? null}
                open={dialog !== null}
                onClose={() => setDialog(null)}
                productOptions={productOptions}
            />

            <ConfirmDialog
                open={deleting !== null}
                onOpenChange={(open) => !open && !processing && setDeleting(null)}
                processing={processing}
                destructive
                title="Hapus produk dari kerja sama?"
                description={
                    <>
                        <strong>{deleting?.product.name}</strong> akan dihapus dari alokasi kerja sama ini.
                    </>
                }
                confirmLabel="Hapus"
                onConfirm={destroy}
            />
        </SectionCard>
    );
}

type AllocationForm = { product_id: string; quantity: string; unit_value: string; notes: string };

function AllocationDialog({
    collaboration,
    allocation,
    open,
    onClose,
    productOptions,
}: {
    collaboration: Collaboration;
    allocation: ProductAllocation | null;
    open: boolean;
    onClose: () => void;
    productOptions: ProductOption[];
}) {
    const isEdit = allocation !== null;
    const { data, setData, post, put, processing, errors, reset, clearErrors } = useForm<AllocationForm>({
        product_id: '',
        quantity: '1',
        unit_value: '',
        notes: '',
    });

    useEffect(() => {
        if (!open) return;
        clearErrors();
        setData({
            product_id: '',
            quantity: allocation ? String(allocation.quantity) : '1',
            unit_value: allocation ? String(allocation.unit_value) : '',
            notes: allocation?.notes ?? '',
        });
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open, allocation]);

    const selectProduct = (id: string) => {
        const product = productOptions.find((p) => String(p.id) === id);
        setData((current) => ({ ...current, product_id: id, unit_value: product ? String(product.reference_value) : '' }));
    };

    const quantity = Number(data.quantity) || 0;
    const unitValue = Number(data.unit_value) || 0;
    const minimum = allocation?.shipped_quantity ?? 0;

    const close = () => {
        if (processing) return;
        reset();
        onClose();
    };

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        const options = { preserveScroll: true, onSuccess: close };

        if (allocation) {
            put(route('internal.collaboration.produk.update', [collaboration.ulid, allocation.ulid]), options);
        } else {
            post(route('internal.collaboration.produk.store', collaboration.ulid), options);
        }
    };

    return (
        <Dialog open={open} onOpenChange={(value) => !value && close()}>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle className="font-heading text-headline-sm">{isEdit ? 'Ubah alokasi produk' : 'Tambah produk'}</DialogTitle>
                    <DialogDescription className="text-body-md text-on-surface-variant">
                        {isEdit ? `${allocation.product.name} (${allocation.product.sku})` : 'Pilih produk barter untuk kerja sama ini.'}
                    </DialogDescription>
                </DialogHeader>

                <form id="allocation-form" onSubmit={submit} className="flex flex-col gap-4" noValidate>
                    {!isEdit && (
                        <div className="flex flex-col gap-1.5">
                            <Label htmlFor="al-product" className="text-label-md">
                                Produk
                            </Label>
                            <NativeSelect
                                id="al-product"
                                value={data.product_id}
                                onChange={(e) => selectProduct(e.target.value)}
                                aria-invalid={Boolean(errors.product_id)}
                            >
                                <option value="">Pilih produk</option>
                                {productOptions.map((product) => (
                                    <option key={product.id} value={product.id}>
                                        {product.sku} · {product.name}
                                    </option>
                                ))}
                            </NativeSelect>
                            <InputError message={errors.product_id} />
                        </div>
                    )}

                    <div className="grid gap-4 sm:grid-cols-[120px_1fr]">
                        <div className="flex flex-col gap-1.5">
                            <Label htmlFor="al-quantity" className="text-label-md">
                                Jumlah
                            </Label>
                            <Input
                                id="al-quantity"
                                type="number"
                                min={Math.max(1, minimum)}
                                inputMode="numeric"
                                className="tabular"
                                value={data.quantity}
                                onChange={(e) => setData('quantity', e.target.value)}
                                aria-invalid={Boolean(errors.quantity)}
                            />
                            <InputError message={errors.quantity} />
                        </div>
                        <div className="flex flex-col gap-1.5">
                            <Label htmlFor="al-value" className="text-label-md">
                                Nilai per unit (Rp)
                            </Label>
                            <Input
                                id="al-value"
                                type="number"
                                min={0}
                                step={1000}
                                inputMode="numeric"
                                className="tabular"
                                value={data.unit_value}
                                onChange={(e) => setData('unit_value', e.target.value)}
                                aria-describedby="al-value-hint"
                                aria-invalid={Boolean(errors.unit_value)}
                            />
                            <p id="al-value-hint" className="text-body-sm text-on-surface-variant">
                                {isEdit
                                    ? 'Nilai yang tersimpan saat produk dialokasikan.'
                                    : 'Terisi dari harga per pcs produk dan dapat disesuaikan.'}
                            </p>
                            <InputError message={errors.unit_value} />
                        </div>
                    </div>

                    <div className="flex flex-col gap-1.5">
                        <Label htmlFor="al-notes" className="text-label-md">
                            Catatan <span className="text-on-surface-variant font-normal">(opsional)</span>
                        </Label>
                        <Textarea
                            id="al-notes"
                            rows={2}
                            placeholder="mis. warna, varian, atau catatan pengeluaran barang"
                            value={data.notes}
                            onChange={(e) => setData('notes', e.target.value)}
                            aria-invalid={Boolean(errors.notes)}
                        />
                        <InputError message={errors.notes} />
                    </div>

                    <div className="bg-surface-container-low/70 flex items-center justify-between rounded-xl px-4 py-3">
                        <span className="text-label-md text-on-surface-variant">Total nilai</span>
                        <span className="font-heading text-on-surface tabular text-[18px] font-bold">{formatRupiah(quantity * unitValue)}</span>
                    </div>
                </form>

                <DialogFooter>
                    <Button type="button" variant="outline" onClick={close} disabled={processing}>
                        Batal
                    </Button>
                    <Button type="submit" form="allocation-form" disabled={processing || (!isEdit && data.product_id === '')}>
                        {processing && <LoaderCircle className="animate-spin" />}
                        {isEdit ? 'Simpan perubahan' : 'Tambah produk'}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
