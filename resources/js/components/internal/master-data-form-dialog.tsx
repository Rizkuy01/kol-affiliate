import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { type Option } from '@/types';
import { useForm } from '@inertiajs/react';
import { CircleNotchIcon } from '@phosphor-icons/react';
import { FormEventHandler, useEffect, useRef } from 'react';

export interface MasterDataRow {
    id: number;
    name: string;
    code: string;
    is_active: boolean;
    tracking_url_template?: string | null;
    required_document_categories?: string[];
}

export interface MasterDataJenis {
    value: string;
    label: string;
    description: string;
    extra_fields: string[];
}

type MasterDataForm = {
    name: string;
    code: string;
    is_active: boolean;
    tracking_url_template: string;
    required_document_categories: string[];
};

interface Props {
    jenis: MasterDataJenis;
    row: MasterDataRow | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    documentCategories: Option[];
}

/** Pesan error pertama untuk elemen array, mis. "required_document_categories.0". */
function firstNestedError(errors: Record<string, string | undefined>, prefix: string): string | undefined {
    return Object.entries(errors).find(([key]) => key.startsWith(prefix))?.[1];
}

/** Kode dibuat otomatis dari nama: huruf kecil, angka, dan tanda hubung. */
function slugify(value: string): string {
    return value
        .toLowerCase()
        .normalize('NFKD')
        .replace(/[̀-ͯ]/g, '')
        .replace(/&/g, ' ')
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '')
        .slice(0, 50);
}

export default function MasterDataFormDialog({ jenis, row, open, onOpenChange, documentCategories }: Props) {
    const isEdit = row !== null;
    const codeTouched = useRef(isEdit);

    const { data, setData, post, put, processing, errors, reset, clearErrors } = useForm<MasterDataForm>({
        name: '',
        code: '',
        is_active: true,
        tracking_url_template: '',
        required_document_categories: [],
    });

    useEffect(() => {
        if (!open) return;
        clearErrors();
        codeTouched.current = row !== null;
        setData({
            name: row?.name ?? '',
            code: row?.code ?? '',
            is_active: row?.is_active ?? true,
            tracking_url_template: row?.tracking_url_template ?? '',
            required_document_categories: row?.required_document_categories ?? [],
        });
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open, row]);

    const hasField = (field: string) => jenis.extra_fields.includes(field);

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
            put(route('internal.pengaturan.master.update', { jenis: jenis.value, id: row.id }), options);
        } else {
            post(route('internal.pengaturan.master.store', { jenis: jenis.value }), options);
        }
    };

    const toggleDocument = (value: string, checked: boolean) => {
        setData(
            'required_document_categories',
            checked ? [...data.required_document_categories, value] : data.required_document_categories.filter((v) => v !== value),
        );
    };

    const title = `${isEdit ? 'Ubah' : 'Tambah'} ${jenis.label.toLowerCase()}`;

    return (
        <Dialog open={open} onOpenChange={(value) => !processing && onOpenChange(value)}>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle className="font-heading text-headline-sm">{title}</DialogTitle>
                    <DialogDescription className="text-body-md text-on-surface-variant">{jenis.description}</DialogDescription>
                </DialogHeader>

                <form id="master-data-form" onSubmit={submit} className="flex flex-col gap-4" noValidate>
                    <div className="flex flex-col gap-1.5">
                        <Label htmlFor="md-name" className="text-label-md">
                            Nama
                        </Label>
                        <Input
                            id="md-name"
                            value={data.name}
                            autoFocus
                            onChange={(e) => {
                                const name = e.target.value;
                                setData((prev) => ({ ...prev, name, code: codeTouched.current ? prev.code : slugify(name) }));
                            }}
                            aria-invalid={Boolean(errors.name)}
                        />
                        <InputError message={errors.name} />
                    </div>

                    <div className="flex flex-col gap-1.5">
                        <Label htmlFor="md-code" className="text-label-md">
                            Kode
                        </Label>
                        <Input
                            id="md-code"
                            value={data.code}
                            className="font-mono"
                            onChange={(e) => {
                                codeTouched.current = true;
                                setData('code', e.target.value.toLowerCase());
                            }}
                            aria-describedby="md-code-hint"
                            aria-invalid={Boolean(errors.code)}
                        />
                        <p id="md-code-hint" className="text-body-sm text-on-surface-variant">
                            Huruf kecil, angka, tanda hubung (-) atau garis bawah (_). Dipakai untuk integrasi dan import data.
                        </p>
                        <InputError message={errors.code} />
                    </div>

                    {hasField('tracking_url_template') && (
                        <div className="flex flex-col gap-1.5">
                            <Label htmlFor="md-tracking" className="text-label-md">
                                Template URL pelacakan <span className="text-on-surface-variant font-normal">(opsional)</span>
                            </Label>
                            <Input
                                id="md-tracking"
                                value={data.tracking_url_template}
                                className="font-mono"
                                placeholder="https://contoh-ekspedisi.co.id/lacak?resi={awb}"
                                onChange={(e) => setData('tracking_url_template', e.target.value)}
                                aria-describedby="md-tracking-hint"
                                aria-invalid={Boolean(errors.tracking_url_template)}
                            />
                            <p id="md-tracking-hint" className="text-body-sm text-on-surface-variant">
                                Alamat halaman lacak resmi ekspedisi. Jika situsnya mendukung, tulis <code className="font-mono">{'{awb}'}</code> di
                                posisi nomor resi agar hasil lacak langsung terbuka; tanpa <code className="font-mono">{'{awb}'}</code>, resi disalin
                                otomatis untuk ditempel di halaman tersebut.
                            </p>
                            <InputError message={errors.tracking_url_template} />
                        </div>
                    )}

                    {hasField('required_document_categories') && (
                        <fieldset className="flex flex-col gap-2">
                            <legend className="text-label-md text-on-surface mb-1">Dokumen wajib</legend>
                            <p className="text-body-sm text-on-surface-variant -mt-1 mb-1">
                                Dokumen yang harus dilampirkan saat membuat pengajuan pembayaran jenis ini.
                            </p>
                            {documentCategories.map((category) => {
                                const id = `md-doc-${category.value}`;
                                return (
                                    <div key={category.value} className="flex items-center gap-2">
                                        <Checkbox
                                            id={id}
                                            checked={data.required_document_categories.includes(category.value)}
                                            onCheckedChange={(checked) => toggleDocument(category.value, checked === true)}
                                        />
                                        <Label htmlFor={id} className="text-body-md cursor-pointer font-normal">
                                            {category.label}
                                        </Label>
                                    </div>
                                );
                            })}
                            <InputError message={errors.required_document_categories ?? firstNestedError(errors, 'required_document_categories.')} />
                        </fieldset>
                    )}

                    <div className="flex items-center gap-2">
                        <Checkbox id="md-active" checked={data.is_active} onCheckedChange={(checked) => setData('is_active', checked === true)} />
                        <Label htmlFor="md-active" className="text-body-md cursor-pointer font-normal">
                            Aktif (muncul sebagai pilihan di form)
                        </Label>
                    </div>
                </form>

                <DialogFooter className="gap-2">
                    <Button variant="outline" type="button" onClick={() => onOpenChange(false)} disabled={processing}>
                        Batal
                    </Button>
                    <Button type="submit" form="master-data-form" disabled={processing}>
                        {processing && <CircleNotchIcon className="animate-spin" />}
                        {isEdit ? 'Simpan perubahan' : 'Simpan'}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
