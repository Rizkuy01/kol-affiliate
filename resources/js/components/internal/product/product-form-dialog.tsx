import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { type ProductRow } from '@/types/product';
import { useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { type FormEventHandler, useEffect } from 'react';

type ProductForm = {
    sku: string;
    name: string;
    category: string;
    reference_value: string;
};

interface Props {
    product: ProductRow | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    categories: string[];
}

/** Tambah/ubah master produk (FR-PRD-01). */
export default function ProductFormDialog({ product, open, onOpenChange, categories }: Props) {
    const isEdit = product !== null;
    const { data, setData, post, put, processing, errors, reset, clearErrors } = useForm<ProductForm>({
        sku: '',
        name: '',
        category: '',
        reference_value: '',
    });

    useEffect(() => {
        if (!open) return;
        clearErrors();
        setData({
            sku: product?.sku ?? '',
            name: product?.name ?? '',
            category: product?.category ?? '',
            reference_value: product ? String(product.reference_value) : '',
        });
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open, product]);

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        const options = {
            preserveScroll: true,
            onSuccess: () => {
                onOpenChange(false);
                reset();
            },
        };

        if (isEdit) {
            put(route('internal.produk.update', product.ulid), options);
        } else {
            post(route('internal.produk.store'), options);
        }
    };

    return (
        <Dialog open={open} onOpenChange={(value) => !processing && onOpenChange(value)}>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle className="font-heading text-headline-sm">{isEdit ? 'Ubah produk' : 'Tambah produk'}</DialogTitle>
                    <DialogDescription className="text-body-md text-on-surface-variant">
                        Nilai acuan dipakai sebagai nilai awal saat produk dialokasikan ke kerja sama.
                    </DialogDescription>
                </DialogHeader>

                <form id="product-form" onSubmit={submit} className="flex flex-col gap-4" noValidate>
                    <div className="grid gap-4 sm:grid-cols-[180px_1fr]">
                        <div className="flex flex-col gap-1.5">
                            <Label htmlFor="pr-sku" className="text-label-md">
                                SKU
                            </Label>
                            <Input
                                id="pr-sku"
                                value={data.sku}
                                className="font-mono uppercase"
                                autoFocus={!isEdit}
                                onChange={(e) => setData('sku', e.target.value.toUpperCase())}
                                aria-invalid={Boolean(errors.sku)}
                            />
                            <InputError message={errors.sku} />
                        </div>
                        <div className="flex flex-col gap-1.5">
                            <Label htmlFor="pr-name" className="text-label-md">
                                Nama produk
                            </Label>
                            <Input
                                id="pr-name"
                                value={data.name}
                                onChange={(e) => setData('name', e.target.value)}
                                aria-invalid={Boolean(errors.name)}
                            />
                            <InputError message={errors.name} />
                        </div>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="flex flex-col gap-1.5">
                            <Label htmlFor="pr-category" className="text-label-md">
                                Kategori <span className="text-on-surface-variant font-normal">(opsional)</span>
                            </Label>
                            <Input
                                id="pr-category"
                                list="pr-category-options"
                                value={data.category}
                                placeholder="mis. Skincare"
                                onChange={(e) => setData('category', e.target.value)}
                                aria-invalid={Boolean(errors.category)}
                            />
                            <datalist id="pr-category-options">
                                {categories.map((category) => (
                                    <option key={category} value={category} />
                                ))}
                            </datalist>
                            <InputError message={errors.category} />
                        </div>
                        <div className="flex flex-col gap-1.5">
                            <Label htmlFor="pr-value" className="text-label-md">
                                Nilai acuan (Rp)
                            </Label>
                            <Input
                                id="pr-value"
                                type="number"
                                min={0}
                                step={1000}
                                inputMode="numeric"
                                className="tabular"
                                value={data.reference_value}
                                onChange={(e) => setData('reference_value', e.target.value)}
                                aria-invalid={Boolean(errors.reference_value)}
                            />
                            <InputError message={errors.reference_value} />
                        </div>
                    </div>
                    {isEdit && (
                        <p className="text-body-sm text-on-surface-variant">Mengubah nilai acuan tidak mengubah nilai pada alokasi yang sudah ada.</p>
                    )}
                </form>

                <DialogFooter>
                    <Button type="button" variant="outline" onClick={() => onOpenChange(false)} disabled={processing}>
                        Batal
                    </Button>
                    <Button type="submit" form="product-form" disabled={processing}>
                        {processing && <LoaderCircle className="animate-spin" />}
                        {isEdit ? 'Simpan perubahan' : 'Tambah produk'}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
