import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { Textarea } from '@/components/ui/textarea';
import { formatRupiah } from '@/lib/format';
import { cn } from '@/lib/utils';
import { type PaymentFormOptions, type PaymentRequestDetail } from '@/types/payment';
import { useForm } from '@inertiajs/react';
import { CheckCircleIcon, CircleNotchIcon, LockIcon, PlusIcon, TrashIcon, WarningCircleIcon } from '@phosphor-icons/react';
import { type FormEventHandler, useEffect, useMemo } from 'react';

type Props = {
    open: boolean;
    onClose: () => void;
    options: PaymentFormOptions;
    /** Untuk membuat pengajuan dari tab Pembayaran kerja sama. */
    collaborationUlid?: string;
    /** Untuk mengubah pengajuan yang ada. */
    paymentRequest?: PaymentRequestDetail;
};

type TermForm = { ulid: string; name: string; amount: string; due_date: string };
type DocumentForm = { category: string; file: File | null };

type Form = {
    payment_type_id: string;
    reason: string;
    recipient_name: string;
    bank_name: string;
    bank_account_number: string;
    bank_account_holder: string;
    terms: TermForm[];
    documents: DocumentForm[];
};

const digits = (value: string) => value.replace(/\D/g, '');
const groupThousands = (value: string) => (value === '' ? '' : Number(value).toLocaleString('id-ID'));

/** Buat atau ubah pengajuan pembayaran (FR-PAY-01..05). Total dihitung dari termin. */
export default function PaymentFormDialog({ open, onClose, options, collaborationUlid, paymentRequest }: Props) {
    const isEdit = paymentRequest !== undefined;

    const initial = useMemo<Form>(
        () => ({
            payment_type_id: paymentRequest ? String(paymentRequest.payment_type_id) : '',
            reason: paymentRequest?.reason ?? '',
            recipient_name: paymentRequest?.recipient_name ?? options.defaults.recipient_name,
            bank_name: (paymentRequest ? paymentRequest.bank.name : options.defaults.bank_name) ?? '',
            bank_account_number: (paymentRequest ? paymentRequest.bank.account_number : options.defaults.bank_account_number) ?? '',
            bank_account_holder: (paymentRequest ? paymentRequest.bank.account_holder : options.defaults.bank_account_holder) ?? '',
            terms: paymentRequest
                ? paymentRequest.terms.map((term) => ({
                      ulid: term.ulid,
                      name: term.name,
                      amount: String(Math.round(term.amount)),
                      due_date: term.due_date ?? '',
                  }))
                : [{ ulid: '', name: 'Pembayaran penuh', amount: '', due_date: '' }],
            documents: [],
        }),
        [paymentRequest, options.defaults],
    );

    const { data, setData, post, processing, errors, clearErrors, transform } = useForm<Form>(initial);
    const errorFor = (key: string) => (errors as Record<string, string | undefined>)[key];

    useEffect(() => {
        if (!open) return;
        clearErrors();
        setData(initial);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open]);

    const total = data.terms.reduce((sum, term) => sum + (Number(term.amount) || 0), 0);
    const type = options.paymentTypes.find((t) => String(t.value) === data.payment_type_id);
    const uploadedCategories = new Set(data.documents.filter((d) => d.file).map((d) => d.category));
    const existingCategories = new Set(paymentRequest?.documents.map((d) => d.category.value) ?? []);

    const setTerm = (index: number, values: Partial<TermForm>) =>
        setData(
            'terms',
            data.terms.map((term, i) => (i === index ? { ...term, ...values } : term)),
        );
    const addTerm = () => {
        const next = data.terms.length + 1;
        // Dua termin pertama paling umum: DP lalu Pelunasan.
        const renamed = data.terms.length === 1 && data.terms[0].name === 'Pembayaran penuh' ? [{ ...data.terms[0], name: 'DP' }] : data.terms;
        setData('terms', [...renamed, { ulid: '', name: next === 2 ? 'Pelunasan' : `Termin ${next}`, amount: '', due_date: '' }]);
    };
    const removeTerm = (index: number) =>
        setData(
            'terms',
            data.terms.filter((_, i) => i !== index),
        );

    const setDocument = (index: number, values: Partial<DocumentForm>) =>
        setData(
            'documents',
            data.documents.map((doc, i) => (i === index ? { ...doc, ...values } : doc)),
        );

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        const visit = { forceFormData: true, preserveScroll: true, onSuccess: () => onClose() };

        transform((form) => {
            const payload: Record<string, unknown> = {
                ...form,
                terms: form.terms.map((term) => ({
                    ...(term.ulid ? { ulid: term.ulid } : {}),
                    name: term.name,
                    amount: term.amount,
                    due_date: term.due_date,
                })),
                documents: form.documents.filter((doc) => doc.file !== null),
                ...(isEdit ? { _method: 'put' } : {}),
            };
            // Tanpa izin melihat rekening, rekening diambil dari data talent oleh server.
            if (!options.canEditBank) {
                delete payload.bank_name;
                delete payload.bank_account_number;
                delete payload.bank_account_holder;
            }
            return payload;
        });

        if (isEdit) {
            post(route('internal.keuangan.pengajuan.update', paymentRequest.ulid), visit);
        } else if (collaborationUlid) {
            post(route('internal.collaboration.pembayaran.store', collaborationUlid), visit);
        }
    };

    const missingBank = !options.canEditBank && !options.talentHasBank && !isEdit;

    return (
        <Dialog open={open} onOpenChange={(value) => !value && !processing && onClose()}>
            <DialogContent className="max-h-[92vh] overflow-y-auto sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle className="font-heading text-headline-sm">{isEdit ? 'Ubah pengajuan' : 'Buat pengajuan pembayaran'}</DialogTitle>
                    <DialogDescription className="text-body-md text-on-surface-variant">
                        {isEdit
                            ? `${paymentRequest.reference_no} · dapat diubah selama belum ada termin yang dibayar.`
                            : 'Pengajuan langsung diteruskan ke Finance dengan status Belum dibayar.'}
                    </DialogDescription>
                </DialogHeader>

                <form id="payment-form" onSubmit={submit} className="flex flex-col gap-5" noValidate>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="flex flex-col gap-1.5">
                            <Label htmlFor="pay-type" className="text-label-md">
                                Jenis pembayaran
                            </Label>
                            <NativeSelect
                                id="pay-type"
                                value={data.payment_type_id}
                                onChange={(e) => setData('payment_type_id', e.target.value)}
                                aria-invalid={Boolean(errors.payment_type_id)}
                            >
                                <option value="">Pilih jenis</option>
                                {options.paymentTypes.map((option) => (
                                    <option key={option.value} value={option.value}>
                                        {option.label}
                                    </option>
                                ))}
                            </NativeSelect>
                            <InputError message={errors.payment_type_id} />
                        </div>
                        <div className="flex flex-col gap-1.5">
                            <Label htmlFor="pay-recipient" className="text-label-md">
                                Nama penerima
                            </Label>
                            <Input
                                id="pay-recipient"
                                value={data.recipient_name}
                                onChange={(e) => setData('recipient_name', e.target.value)}
                                aria-invalid={Boolean(errors.recipient_name)}
                            />
                            <InputError message={errors.recipient_name} />
                        </div>
                    </div>

                    <div className="flex flex-col gap-1.5">
                        <Label htmlFor="pay-reason" className="text-label-md">
                            Alasan pembayaran
                        </Label>
                        <Textarea
                            id="pay-reason"
                            rows={2}
                            placeholder="mis. Fee 2 Reels + 1 TikTok sesuai kesepakatan"
                            value={data.reason}
                            onChange={(e) => setData('reason', e.target.value)}
                            aria-invalid={Boolean(errors.reason)}
                        />
                        <InputError message={errors.reason} />
                    </div>

                    <fieldset className="flex flex-col gap-3">
                        <legend className="text-title-sm text-on-surface mb-2">Rekening tujuan</legend>
                        {options.canEditBank ? (
                            <div className="grid gap-4 sm:grid-cols-[160px_1fr]">
                                <div className="flex flex-col gap-1.5">
                                    <Label htmlFor="pay-bank" className="text-label-md">
                                        Bank
                                    </Label>
                                    <Input
                                        id="pay-bank"
                                        placeholder="mis. BCA"
                                        value={data.bank_name}
                                        onChange={(e) => setData('bank_name', e.target.value)}
                                        aria-invalid={Boolean(errors.bank_name)}
                                    />
                                    <InputError message={errors.bank_name} />
                                </div>
                                <div className="flex flex-col gap-1.5">
                                    <Label htmlFor="pay-account" className="text-label-md">
                                        Nomor rekening
                                    </Label>
                                    <Input
                                        id="pay-account"
                                        inputMode="numeric"
                                        autoComplete="off"
                                        className="font-mono"
                                        value={data.bank_account_number}
                                        onChange={(e) => setData('bank_account_number', e.target.value)}
                                        aria-invalid={Boolean(errors.bank_account_number)}
                                    />
                                    <InputError message={errors.bank_account_number} />
                                </div>
                                <div className="flex flex-col gap-1.5 sm:col-span-2">
                                    <Label htmlFor="pay-holder" className="text-label-md">
                                        Nama pemilik rekening
                                    </Label>
                                    <Input
                                        id="pay-holder"
                                        value={data.bank_account_holder}
                                        onChange={(e) => setData('bank_account_holder', e.target.value)}
                                        aria-invalid={Boolean(errors.bank_account_holder)}
                                    />
                                    <InputError message={errors.bank_account_holder} />
                                    {!isEdit && (
                                        <p className="text-body-sm text-on-surface-variant">
                                            {options.talentHasBank
                                                ? 'Terisi dari Data Sensitif talent; dapat diubah untuk pengajuan ini.'
                                                : 'Talent belum memiliki data rekening di profilnya; isi rekening untuk pengajuan ini.'}
                                        </p>
                                    )}
                                </div>
                            </div>
                        ) : (
                            <div
                                className={cn(
                                    'text-body-md flex gap-2.5 rounded-xl px-4 py-3',
                                    missingBank ? 'bg-error-container text-on-error-container' : 'bg-surface-container-low/70 text-on-surface',
                                )}
                            >
                                <LockIcon className="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                                <p>
                                    {missingBank
                                        ? 'Talent belum memiliki data rekening. Minta Admin melengkapi Data Sensitif talent lebih dulu.'
                                        : `Rekening ${isEdit ? (paymentRequest.bank.account_number ?? '') : (options.defaults.masked_account_number ?? '')} diambil dari data talent. Hanya Admin dan Finance yang dapat melihat atau mengubah rekening.`}
                                </p>
                            </div>
                        )}
                        {!options.canEditBank && <InputError message={errors.bank_account_number} />}
                    </fieldset>

                    <fieldset className="flex flex-col gap-3">
                        <div className="flex items-center justify-between gap-3">
                            <legend className="text-title-sm text-on-surface">Termin</legend>
                            <p className="text-body-md text-on-surface-variant">
                                Total <span className="text-title-sm text-on-surface tabular">{formatRupiah(total)}</span>
                            </p>
                        </div>
                        <ol className="flex flex-col gap-3">
                            {data.terms.map((term, index) => (
                                <li key={term.ulid || `new-${index}`} className="bg-surface-container-low/70 rounded-xl p-3">
                                    <div className="grid gap-3 sm:grid-cols-[1fr_170px_150px_auto] sm:items-start">
                                        <div className="flex flex-col gap-1.5">
                                            <Label htmlFor={`term-name-${index}`} className="text-label-md">
                                                Nama termin {index + 1}
                                            </Label>
                                            <Input
                                                id={`term-name-${index}`}
                                                value={term.name}
                                                onChange={(e) => setTerm(index, { name: e.target.value })}
                                                aria-invalid={Boolean(errorFor(`terms.${index}.name`))}
                                            />
                                            <InputError message={errorFor(`terms.${index}.name`)} />
                                        </div>
                                        <div className="flex flex-col gap-1.5">
                                            <Label htmlFor={`term-amount-${index}`} className="text-label-md">
                                                Nominal (Rp)
                                            </Label>
                                            <Input
                                                id={`term-amount-${index}`}
                                                inputMode="numeric"
                                                className="tabular text-right"
                                                placeholder="0"
                                                value={groupThousands(term.amount)}
                                                onChange={(e) => setTerm(index, { amount: digits(e.target.value).slice(0, 13) })}
                                                aria-invalid={Boolean(errorFor(`terms.${index}.amount`))}
                                            />
                                            <InputError message={errorFor(`terms.${index}.amount`)} />
                                        </div>
                                        <div className="flex flex-col gap-1.5">
                                            <Label htmlFor={`term-due-${index}`} className="text-label-md">
                                                Jatuh tempo <span className="text-on-surface-variant font-normal">(opsional)</span>
                                            </Label>
                                            <Input
                                                id={`term-due-${index}`}
                                                type="date"
                                                value={term.due_date}
                                                onChange={(e) => setTerm(index, { due_date: e.target.value })}
                                                aria-invalid={Boolean(errorFor(`terms.${index}.due_date`))}
                                            />
                                            <InputError message={errorFor(`terms.${index}.due_date`)} />
                                        </div>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            className="text-error sm:mt-[26px]"
                                            aria-label={`Hapus termin ${term.name || index + 1}`}
                                            disabled={data.terms.length === 1}
                                            onClick={() => removeTerm(index)}
                                        >
                                            <TrashIcon />
                                        </Button>
                                    </div>
                                </li>
                            ))}
                        </ol>
                        <InputError message={errors.terms} />
                        {data.terms.length < options.maxTerms && (
                            <Button type="button" variant="outline" size="sm" className="self-start" onClick={addTerm}>
                                <PlusIcon />
                                Tambah termin
                            </Button>
                        )}
                    </fieldset>

                    <fieldset className="flex flex-col gap-3">
                        <legend className="text-title-sm text-on-surface mb-2">Dokumen pendukung</legend>
                        {type && type.required_documents.length > 0 && (
                            <ul className="flex flex-col gap-1.5" aria-label="Dokumen wajib">
                                {type.required_documents.map((doc) => {
                                    const ready = doc.from_talent
                                        ? doc.available
                                        : uploadedCategories.has(doc.value) || existingCategories.has(doc.value);
                                    return (
                                        <li
                                            key={doc.value}
                                            className={cn('text-body-md flex items-center gap-2', ready ? 'text-success' : 'text-on-surface-variant')}
                                        >
                                            {ready ? (
                                                <CheckCircleIcon className="size-4" aria-hidden="true" />
                                            ) : (
                                                <WarningCircleIcon className="size-4" aria-hidden="true" />
                                            )}
                                            <span>
                                                {doc.label} wajib
                                                {doc.from_talent
                                                    ? doc.available
                                                        ? ' · tersedia di data talent'
                                                        : ' · belum ada di Data Sensitif talent'
                                                    : ready
                                                      ? ' · siap'
                                                      : ' · unggah di bawah'}
                                            </span>
                                        </li>
                                    );
                                })}
                            </ul>
                        )}
                        {data.documents.map((doc, index) => (
                            <div key={index} className="grid gap-3 sm:grid-cols-[220px_1fr_auto] sm:items-start">
                                <div className="flex flex-col gap-1.5">
                                    <Label htmlFor={`doc-category-${index}`} className="sr-only">
                                        Jenis dokumen {index + 1}
                                    </Label>
                                    <NativeSelect
                                        id={`doc-category-${index}`}
                                        value={doc.category}
                                        onChange={(e) => setDocument(index, { category: e.target.value })}
                                    >
                                        {options.documentCategories.map((option) => (
                                            <option key={option.value} value={option.value}>
                                                {option.label}
                                            </option>
                                        ))}
                                    </NativeSelect>
                                    <InputError message={errorFor(`documents.${index}.category`)} />
                                </div>
                                <div className="flex flex-col gap-1.5">
                                    <Label htmlFor={`doc-file-${index}`} className="sr-only">
                                        File dokumen {index + 1}
                                    </Label>
                                    <Input
                                        id={`doc-file-${index}`}
                                        type="file"
                                        accept=".pdf,.jpg,.jpeg,.png"
                                        className="h-auto py-2"
                                        onChange={(e) => setDocument(index, { file: e.target.files?.[0] ?? null })}
                                        aria-invalid={Boolean(errorFor(`documents.${index}.file`))}
                                    />
                                    <InputError message={errorFor(`documents.${index}.file`)} />
                                </div>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    className="text-error"
                                    aria-label={`Hapus dokumen ${index + 1}`}
                                    onClick={() =>
                                        setData(
                                            'documents',
                                            data.documents.filter((_, i) => i !== index),
                                        )
                                    }
                                >
                                    <TrashIcon />
                                </Button>
                            </div>
                        ))}
                        <InputError message={errors.documents} />
                        <div className="flex flex-wrap items-center gap-3">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() =>
                                    setData('documents', [
                                        ...data.documents,
                                        {
                                            category:
                                                type?.required_documents.find((d) => !d.from_talent && !uploadedCategories.has(d.value))?.value ??
                                                options.documentCategories[0]?.value ??
                                                '',
                                            file: null,
                                        },
                                    ])
                                }
                            >
                                <PlusIcon />
                                Tambah dokumen
                            </Button>
                            <p className="text-body-sm text-on-surface-variant">PDF, JPG, atau PNG, maksimal 5 MB per file.</p>
                        </div>
                    </fieldset>
                </form>

                <DialogFooter>
                    <Button type="button" variant="outline" onClick={onClose} disabled={processing}>
                        Batal
                    </Button>
                    <Button type="submit" form="payment-form" disabled={processing || missingBank}>
                        {processing && <CircleNotchIcon className="animate-spin" />}
                        {isEdit ? 'Simpan perubahan' : 'Ajukan pembayaran'}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
