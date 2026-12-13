import InputError from '@/components/input-error';
import ProductThumb from '@/components/internal/product/product-thumb';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { formatPhone } from '@/lib/format';
import { cn } from '@/lib/utils';
import { type ShipmentDetail, type ShipmentFormOptions, type ShipmentStatusValue } from '@/types/shipment';
import { useForm } from '@inertiajs/react';
import { CircleNotchIcon } from '@phosphor-icons/react';
import { type FormEventHandler, useEffect, useMemo } from 'react';

type Props = {
    open: boolean;
    onClose: () => void;
    options: ShipmentFormOptions;
    /** Untuk membuat pengiriman baru dari tab Pengiriman kerja sama. */
    collaborationUlid?: string;
    /** Untuk mengubah pengiriman yang ada. */
    shipment?: ShipmentDetail;
    allowsItemChanges?: boolean;
};

type Form = {
    status: ShipmentStatusValue;
    courier_id: string;
    awb_number: string;
    shipped_at: string;
    estimated_arrival: string;
    talent_address_id: string;
    quantities: Record<string, string>;
};

const today = () => new Date().toLocaleDateString('en-CA');

export default function ShipmentFormDialog({ open, onClose, options, collaborationUlid, shipment, allowsItemChanges = true }: Props) {
    const isEdit = shipment !== undefined;
    const editItems = !isEdit || allowsItemChanges;

    const initial = useMemo<Form>(() => {
        const ownQuantity = new Map(shipment?.items.map((item) => [item.allocation, item.quantity]) ?? []);
        const primary = options.addresses.find((a) => a.is_primary) ?? options.addresses[0];

        return {
            status: shipment?.status.value ?? 'packing',
            courier_id: shipment ? String(shipment.courier_id) : '',
            awb_number: shipment?.awb_number ?? '',
            shipped_at: shipment?.shipped_at ?? '',
            estimated_arrival: shipment?.estimated_arrival ?? '',
            talent_address_id: String(shipment?.talent_address_id ?? primary?.id ?? ''),
            // Pengiriman baru: semua sisa terisi; tinggal dikurangi atau dikosongkan.
            quantities: Object.fromEntries(options.allocations.map((a) => [a.ulid, String(shipment ? (ownQuantity.get(a.ulid) ?? 0) : a.available)])),
        };
    }, [options, shipment]);

    const { data, setData, transform, post, put, processing, errors, clearErrors } = useForm<Form>(initial);

    // Hanya saat dialog dibuka: props halaman dimuat ulang setelah galat validasi,
    // dan isian serta pesan galat tidak boleh hilang karenanya.
    useEffect(() => {
        if (!open) return;
        clearErrors();
        setData(initial);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open]);

    // Baris yang dikirim ke server, dalam urutan yang sama dengan pesan galat items.N.
    const sentItems = options.allocations
        .map((a) => ({ allocation: a.ulid, quantity: Number(data.quantities[a.ulid]) || 0 }))
        .filter((item) => item.quantity > 0);
    const itemError = (ulid: string) => {
        const index = sentItems.findIndex((item) => item.allocation === ulid);
        return index >= 0 ? (errors as Record<string, string | undefined>)[`items.${index}.quantity`] : undefined;
    };
    const totalQuantity = sentItems.reduce((sum, item) => sum + item.quantity, 0);

    const handedOver = ['in_transit', 'delivered', 'failed', 'returned'].includes(data.status);

    const close = () => {
        if (processing) return;
        onClose();
    };

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        transform((form) => ({
            ...(isEdit ? {} : { status: form.status }),
            courier_id: form.courier_id,
            awb_number: form.awb_number,
            shipped_at: form.shipped_at || null,
            estimated_arrival: form.estimated_arrival || null,
            ...(editItems ? { talent_address_id: form.talent_address_id, items: sentItems } : {}),
        }));
        const opts = { preserveScroll: true, onSuccess: () => onClose() };

        if (shipment) {
            put(route('internal.pengiriman.update', shipment.ulid), opts);
        } else if (collaborationUlid) {
            post(route('internal.collaboration.pengiriman.store', collaborationUlid), opts);
        }
    };

    return (
        <Dialog open={open} onOpenChange={(value) => !value && close()}>
            <DialogContent className="max-h-[92vh] overflow-y-auto sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle className="font-heading text-headline-sm">{isEdit ? 'Ubah pengiriman' : 'Buat pengiriman'}</DialogTitle>
                    <DialogDescription className="text-body-md text-on-surface-variant">
                        {isEdit
                            ? editItems
                                ? `${shipment.reference_no} · barang dan alamat masih dapat diubah selama belum diserahkan ke ekspedisi.`
                                : `${shipment.reference_no} · barang sudah diserahkan ke ekspedisi, jadi hanya data ekspedisi dan tanggal yang dapat diubah.`
                            : 'Pilih alamat, ekspedisi, dan produk yang dikirim. Satu produk dapat dikirim bertahap.'}
                    </DialogDescription>
                </DialogHeader>

                <form id="shipment-form" onSubmit={submit} className="flex flex-col gap-5" noValidate>
                    {!isEdit && (
                        <fieldset className="flex flex-col gap-1.5">
                            <legend className="text-label-md mb-1.5">Status awal</legend>
                            <div className="grid grid-cols-3 gap-2">
                                {options.initialStatuses.map((option) => (
                                    <label
                                        key={option.value}
                                        className={cn(
                                            'border-outline-variant text-body-md has-[:focus-visible]:ring-ring flex cursor-pointer items-center justify-center rounded-xl border px-3 py-2.5 text-center transition-colors has-[:focus-visible]:ring-2',
                                            data.status === option.value
                                                ? 'border-primary bg-primary-soft text-on-primary-soft font-semibold'
                                                : 'hover:bg-surface-container-low',
                                        )}
                                    >
                                        <input
                                            type="radio"
                                            name="status"
                                            value={option.value}
                                            checked={data.status === option.value}
                                            onChange={() =>
                                                setData((form) => ({
                                                    ...form,
                                                    status: option.value,
                                                    shipped_at: option.value === 'in_transit' && !form.shipped_at ? today() : form.shipped_at,
                                                }))
                                            }
                                            className="sr-only"
                                        />
                                        {option.label}
                                    </label>
                                ))}
                            </div>
                            <InputError message={errors.status} />
                        </fieldset>
                    )}

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="flex flex-col gap-1.5">
                            <Label htmlFor="sh-courier" className="text-label-md">
                                Ekspedisi
                            </Label>
                            <NativeSelect
                                id="sh-courier"
                                value={data.courier_id}
                                onChange={(e) => setData('courier_id', e.target.value)}
                                aria-invalid={Boolean(errors.courier_id)}
                            >
                                <option value="">Pilih ekspedisi</option>
                                {options.couriers.map((courier) => (
                                    <option key={courier.value} value={courier.value}>
                                        {courier.label}
                                    </option>
                                ))}
                            </NativeSelect>
                            <InputError message={errors.courier_id} />
                        </div>
                        <div className="flex flex-col gap-1.5">
                            <Label htmlFor="sh-awb" className="text-label-md">
                                Nomor resi {!handedOver && <span className="text-on-surface-variant font-normal">(opsional)</span>}
                            </Label>
                            <Input
                                id="sh-awb"
                                className="font-mono"
                                autoComplete="off"
                                value={data.awb_number}
                                onChange={(e) => setData('awb_number', e.target.value)}
                                aria-describedby="sh-awb-hint"
                                aria-invalid={Boolean(errors.awb_number)}
                            />
                            <p id="sh-awb-hint" className="text-body-sm text-on-surface-variant">
                                Wajib sejak status Dalam pengiriman.
                            </p>
                            <InputError message={errors.awb_number} />
                        </div>
                        {(handedOver || data.shipped_at !== '') && (
                            <div className="flex flex-col gap-1.5">
                                <Label htmlFor="sh-shipped" className="text-label-md">
                                    Tanggal kirim
                                </Label>
                                <Input
                                    id="sh-shipped"
                                    type="date"
                                    max={today()}
                                    value={data.shipped_at}
                                    onChange={(e) => setData('shipped_at', e.target.value)}
                                    aria-invalid={Boolean(errors.shipped_at)}
                                />
                                <InputError message={errors.shipped_at} />
                            </div>
                        )}
                        <div className="flex flex-col gap-1.5">
                            <Label htmlFor="sh-eta" className="text-label-md">
                                Estimasi tiba <span className="text-on-surface-variant font-normal">(opsional)</span>
                            </Label>
                            <Input
                                id="sh-eta"
                                type="date"
                                value={data.estimated_arrival}
                                onChange={(e) => setData('estimated_arrival', e.target.value)}
                                aria-invalid={Boolean(errors.estimated_arrival)}
                            />
                            <InputError message={errors.estimated_arrival} />
                        </div>
                    </div>

                    {editItems && (
                        <fieldset className="flex flex-col gap-2">
                            <legend className="text-label-md mb-1.5">Alamat tujuan</legend>
                            {options.addresses.length === 0 ? (
                                <p className="border-outline-variant text-body-md text-on-surface-variant rounded-xl border border-dashed px-4 py-3">
                                    Talent belum punya alamat. Tambahkan alamat di halaman talent terlebih dahulu.
                                </p>
                            ) : (
                                <div className="grid gap-2 sm:grid-cols-2">
                                    {options.addresses.map((address) => (
                                        <label
                                            key={address.id}
                                            className={cn(
                                                'border-outline-variant has-[:focus-visible]:ring-ring flex cursor-pointer flex-col gap-0.5 rounded-xl border px-4 py-3 transition-colors has-[:focus-visible]:ring-2',
                                                data.talent_address_id === String(address.id)
                                                    ? 'border-primary bg-primary-soft/40'
                                                    : 'hover:bg-surface-container-low',
                                            )}
                                        >
                                            <input
                                                type="radio"
                                                name="talent_address_id"
                                                value={address.id}
                                                checked={data.talent_address_id === String(address.id)}
                                                onChange={() => setData('talent_address_id', String(address.id))}
                                                className="sr-only"
                                            />
                                            <span className="text-title-sm text-on-surface flex items-center gap-2">
                                                {address.label}
                                                {address.is_primary && <Badge variant="primary">Utama</Badge>}
                                            </span>
                                            <span className="text-body-sm text-on-surface">
                                                {address.recipient_name} · {formatPhone(address.phone)}
                                            </span>
                                            <span className="text-body-sm text-on-surface-variant whitespace-pre-line">{address.text}</span>
                                        </label>
                                    ))}
                                </div>
                            )}
                            {isEdit && (
                                <p className="text-body-sm text-on-surface-variant">
                                    Alamat disimpan saat dipilih; perubahan alamat di data talent tidak mengubah pengiriman ini.
                                </p>
                            )}
                            <InputError message={errors.talent_address_id} />
                        </fieldset>
                    )}

                    {editItems && (
                        <fieldset className="flex flex-col gap-2">
                            <legend className="text-label-md mb-1.5">Produk dikirim</legend>
                            {options.allocations.length === 0 ? (
                                <p className="border-outline-variant text-body-md text-on-surface-variant rounded-xl border border-dashed px-4 py-3">
                                    Belum ada produk yang dialokasikan ke kerja sama ini.
                                </p>
                            ) : (
                                <ul className="border-outline-variant divide-outline-variant/60 divide-y rounded-xl border">
                                    {options.allocations.map((allocation) => {
                                        const error = itemError(allocation.ulid);
                                        const inputId = `sh-qty-${allocation.ulid}`;

                                        return (
                                            <li key={allocation.ulid} className="flex flex-col gap-1 px-4 py-3">
                                                <div className="flex items-center gap-3">
                                                    <ProductThumb url={allocation.cover_url} />
                                                    <label htmlFor={inputId} className="min-w-0 flex-1">
                                                        <span className="text-title-sm text-on-surface block truncate">{allocation.name}</span>
                                                        <span className="text-body-sm text-on-surface-variant">
                                                            <span className="font-mono">{allocation.sku}</span> · sisa {allocation.available} dari{' '}
                                                            {allocation.quantity}
                                                        </span>
                                                    </label>
                                                    <Input
                                                        id={inputId}
                                                        type="number"
                                                        min={0}
                                                        max={allocation.available}
                                                        inputMode="numeric"
                                                        className="tabular w-20 text-right"
                                                        value={data.quantities[allocation.ulid] ?? '0'}
                                                        disabled={allocation.available === 0}
                                                        onChange={(e) =>
                                                            setData('quantities', { ...data.quantities, [allocation.ulid]: e.target.value })
                                                        }
                                                        aria-invalid={Boolean(error)}
                                                    />
                                                </div>
                                                <InputError message={error} />
                                            </li>
                                        );
                                    })}
                                </ul>
                            )}
                            <div className="flex items-center justify-between">
                                <InputError message={(errors as Record<string, string | undefined>).items} />
                                <span className="text-body-sm text-on-surface-variant ml-auto">
                                    Total <span className="text-on-surface tabular font-semibold">{totalQuantity}</span> unit
                                </span>
                            </div>
                        </fieldset>
                    )}
                </form>

                <DialogFooter>
                    <Button type="button" variant="outline" onClick={close} disabled={processing}>
                        Batal
                    </Button>
                    <Button type="submit" form="shipment-form" disabled={processing || (editItems && totalQuantity === 0)}>
                        {processing && <CircleNotchIcon className="animate-spin" />}
                        {isEdit ? 'Simpan perubahan' : 'Buat pengiriman'}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
