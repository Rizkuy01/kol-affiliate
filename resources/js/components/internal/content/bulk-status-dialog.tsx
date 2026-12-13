import InputError from '@/components/input-error';
import { StatusChoices } from '@/components/internal/content/status-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { type BulkResult, type SharedData } from '@/types';
import { type DeliverableListItem, type DeliverableStatus, type DeliverableStatusValue } from '@/types/content';
import { useForm } from '@inertiajs/react';
import { CheckCircleIcon, CircleNotchIcon, WarningCircleIcon, WarningIcon } from '@phosphor-icons/react';
import { type FormEventHandler, useEffect, useMemo, useState } from 'react';

type Props = {
    open: boolean;
    onClose: () => void;
    /** Dipanggil setelah hasil ditutup; daftar pilihan dikosongkan. */
    onDone: () => void;
    deliverables: DeliverableListItem[];
    statusOptions: DeliverableStatus[];
};

type Form = {
    deliverables: string[];
    status: DeliverableStatusValue | '';
    note: string;
    urls: Record<string, string>;
    published_at: string;
};

const FINAL: DeliverableStatusValue[] = ['published', 'cancelled'];
const today = () => new Date().toLocaleDateString('en-CA');

/**
 * Ubah status banyak konten sekaligus dari daftar Konten.
 * Status tujuan hanya yang sah untuk semua konten terpilih; server memeriksa tiap konten
 * dan melewati yang tidak lolos beserta alasannya.
 */
export default function BulkDeliverableStatusDialog({ open, onClose, onDone, deliverables, statusOptions }: Props) {
    const [result, setResult] = useState<BulkResult | null>(null);
    const { data, setData, post, processing, errors, clearErrors, transform } = useForm<Form>({
        deliverables: [],
        status: '',
        note: '',
        urls: {},
        published_at: '',
    });

    const allowed = useMemo(() => {
        if (deliverables.length === 0) return [];
        const common = deliverables.reduce<DeliverableStatusValue[]>(
            (acc, deliverable) => acc.filter((value) => deliverable.next_statuses.includes(value)),
            deliverables[0].next_statuses,
        );
        return statusOptions.filter((option) => common.includes(option.value));
    }, [deliverables, statusOptions]);

    const target = data.status;
    const urlKind = target === 'published' ? 'content' : target === 'in_review' ? 'draft' : null;

    useEffect(() => {
        if (!open) return;
        clearErrors();
        setResult(null);
        setData({
            deliverables: deliverables.map((d) => d.ulid),
            status: allowed.length === 1 ? allowed[0].value : '',
            note: '',
            urls: {},
            published_at: today(),
        });
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open]);

    // Link awal per konten mengikuti jenis link status tujuan.
    useEffect(() => {
        if (!open || urlKind === null) return;
        setData('urls', Object.fromEntries(deliverables.map((d) => [d.ulid, (urlKind === 'content' ? d.content_url : d.draft_url) ?? ''])));
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [urlKind]);

    const finalCount = deliverables.filter((d) => FINAL.includes(d.status.value)).length;
    const correcting = finalCount > 0;
    const revising = target === 'revision_required';
    const noteRequired = correcting || revising;
    const statuses = [...new Set(deliverables.map((d) => d.status.value))];
    const missingUrl = urlKind === 'content' ? deliverables.filter((d) => (data.urls[d.ulid] ?? '').trim() === '').length : 0;
    const fieldErrors = errors as Record<string, string | undefined>;

    const close = () => {
        if (processing) return;
        if (result) {
            onDone();
            return;
        }
        onClose();
    };

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        transform((form) => ({
            ...form,
            urls: urlKind ? form.urls : {},
            published_at: target === 'published' ? form.published_at : '',
        }));
        post(route('internal.konten.status-massal'), {
            preserveScroll: true,
            onSuccess: (page) => {
                const bulk = (page.props as unknown as SharedData).flash?.bulkResult ?? null;
                if (bulk) setResult(bulk);
                else onDone();
            },
        });
    };

    return (
        <Dialog open={open} onOpenChange={(value) => !value && close()}>
            <DialogContent className="max-h-[92vh] overflow-y-auto sm:max-w-2xl">
                {result ? (
                    <ResultView result={result} onDone={onDone} />
                ) : (
                    <>
                        <DialogHeader>
                            <DialogTitle className="font-heading text-headline-sm">Ubah status {deliverables.length} konten</DialogTitle>
                            <DialogDescription className="text-body-md text-on-surface-variant flex flex-wrap items-center gap-1.5">
                                Status saat ini:
                                {statuses.map((value) => {
                                    const option = statusOptions.find((o) => o.value === value);
                                    const count = deliverables.filter((d) => d.status.value === value).length;
                                    return (
                                        option && (
                                            <Badge key={value} variant={option.badge} dot>
                                                {option.label} · {count}
                                            </Badge>
                                        )
                                    );
                                })}
                            </DialogDescription>
                        </DialogHeader>

                        {allowed.length === 0 ? (
                            <div className="bg-warning-container text-on-warning-container text-body-md flex gap-2.5 rounded-xl px-4 py-3">
                                <WarningIcon className="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                                <p>
                                    Konten yang dipilih tidak punya status tujuan yang sama. Pilih konten dengan status yang sama, misalnya lewat
                                    filter status di daftar.
                                </p>
                            </div>
                        ) : (
                            <form id="bulk-deliverable-form" onSubmit={submit} className="flex flex-col gap-4" noValidate>
                                {correcting && (
                                    <div className="bg-warning-container text-on-warning-container text-body-md flex gap-2.5 rounded-xl px-4 py-3">
                                        <WarningIcon className="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                                        <p>
                                            {finalCount} konten sudah berstatus final. Koreksi hanya untuk memperbaiki kesalahan pencatatan dan wajib
                                            disertai alasan.
                                        </p>
                                    </div>
                                )}
                                <InputError message={fieldErrors.deliverables} />

                                <StatusChoices
                                    options={allowed}
                                    value={target}
                                    onChange={(value) => setData('status', value)}
                                    error={errors.status}
                                />

                                {target === 'published' && (
                                    <div className="flex flex-col gap-1.5 sm:max-w-[220px]">
                                        <Label htmlFor="bulk-published" className="text-label-md">
                                            Tanggal tayang
                                        </Label>
                                        <Input
                                            id="bulk-published"
                                            type="date"
                                            max={today()}
                                            value={data.published_at}
                                            onChange={(e) => setData('published_at', e.target.value)}
                                            aria-describedby="bulk-published-hint"
                                            aria-invalid={Boolean(fieldErrors.published_at)}
                                        />
                                        <p id="bulk-published-hint" className="text-body-sm text-on-surface-variant">
                                            Berlaku untuk semua konten yang dipilih.
                                        </p>
                                        <InputError message={fieldErrors.published_at} />
                                    </div>
                                )}

                                {urlKind && (
                                    <fieldset className="flex flex-col gap-2">
                                        <legend className="text-label-md mb-1.5">
                                            {urlKind === 'content' ? 'Link konten' : 'Link draft'}{' '}
                                            {urlKind === 'draft' && <span className="text-on-surface-variant font-normal">(opsional)</span>}
                                        </legend>
                                        <div className="border-outline-variant overflow-hidden rounded-xl border">
                                            <ul className="divide-outline-variant/60 max-h-72 divide-y overflow-y-auto">
                                                {deliverables.map((deliverable) => {
                                                    const id = `bulk-url-${deliverable.ulid}`;
                                                    const error = fieldErrors[`urls.${deliverable.ulid}`];
                                                    return (
                                                        <li
                                                            key={deliverable.ulid}
                                                            className="grid items-center gap-2 px-4 py-2.5 sm:grid-cols-[1fr_260px]"
                                                        >
                                                            <Label htmlFor={id} className="flex flex-col gap-0.5 font-normal">
                                                                <span className="text-title-sm text-on-surface">{deliverable.title}</span>
                                                                <span className="text-body-sm text-on-surface-variant">
                                                                    {deliverable.collaboration.talent} · {deliverable.platform}
                                                                </span>
                                                            </Label>
                                                            <div>
                                                                <Input
                                                                    id={id}
                                                                    type="url"
                                                                    inputMode="url"
                                                                    placeholder="https://…"
                                                                    value={data.urls[deliverable.ulid] ?? ''}
                                                                    onChange={(e) =>
                                                                        setData('urls', { ...data.urls, [deliverable.ulid]: e.target.value })
                                                                    }
                                                                    aria-invalid={Boolean(error)}
                                                                />
                                                                <InputError message={error} />
                                                            </div>
                                                        </li>
                                                    );
                                                })}
                                            </ul>
                                        </div>
                                        {missingUrl > 0 && (
                                            <p className="text-body-sm text-on-surface-variant">
                                                {missingUrl} konten belum diisi linknya dan akan dilewati.
                                            </p>
                                        )}
                                    </fieldset>
                                )}

                                <div className="flex flex-col gap-1.5">
                                    <Label htmlFor="bulk-note" className="text-label-md">
                                        {correcting ? 'Alasan koreksi' : revising ? 'Catatan revisi untuk talent' : 'Catatan'}{' '}
                                        {!noteRequired && <span className="text-on-surface-variant font-normal">(opsional)</span>}
                                    </Label>
                                    <Textarea
                                        id="bulk-note"
                                        rows={2}
                                        value={data.note}
                                        onChange={(e) => setData('note', e.target.value)}
                                        aria-describedby="bulk-note-hint"
                                        aria-invalid={Boolean(fieldErrors.note)}
                                    />
                                    <p id="bulk-note-hint" className="text-body-sm text-on-surface-variant">
                                        {revising
                                            ? 'Catatan yang sama dikirim sebagai catatan untuk talent di setiap konten.'
                                            : 'Dicatat di riwayat perubahan setiap konten.'}
                                    </p>
                                    <InputError message={fieldErrors.note} />
                                </div>
                            </form>
                        )}

                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={close} disabled={processing}>
                                Batal
                            </Button>
                            {allowed.length > 0 && (
                                <Button
                                    type="submit"
                                    form="bulk-deliverable-form"
                                    disabled={processing || target === '' || (noteRequired && data.note.trim() === '')}
                                >
                                    {processing && <CircleNotchIcon className="animate-spin" />}
                                    Ubah {deliverables.length} konten
                                </Button>
                            )}
                        </DialogFooter>
                    </>
                )}
            </DialogContent>
        </Dialog>
    );
}

function ResultView({ result, onDone }: { result: BulkResult; onDone: () => void }) {
    const changed = result.changed.length;
    const skipped = result.skipped.length;

    return (
        <>
            <DialogHeader>
                <DialogTitle className="font-heading text-headline-sm">Hasil ubah status</DialogTitle>
                <DialogDescription className="text-body-md text-on-surface-variant">
                    {changed > 0 ? `${changed} konten sekarang berstatus ${result.status}.` : 'Tidak ada konten yang diubah.'}
                </DialogDescription>
            </DialogHeader>

            {changed > 0 && (
                <div className="bg-success-container/60 text-body-md text-on-surface flex gap-2.5 rounded-xl px-4 py-3">
                    <CheckCircleIcon className="text-success mt-0.5 size-4 shrink-0" aria-hidden="true" />
                    <div>
                        <p className="text-title-sm">{changed} diubah</p>
                        <ul className="text-body-md text-on-surface-variant mt-0.5">
                            {result.changed.map((name) => (
                                <li key={name}>{name}</li>
                            ))}
                        </ul>
                    </div>
                </div>
            )}

            {skipped > 0 && (
                <section aria-labelledby="bulk-skipped-title" className="flex flex-col gap-2">
                    <h3 id="bulk-skipped-title" className="text-title-sm text-on-surface flex items-center gap-2">
                        <WarningCircleIcon className="text-error size-4" aria-hidden="true" />
                        {skipped} dilewati
                    </h3>
                    <ul className="border-outline-variant divide-outline-variant/60 max-h-72 divide-y overflow-y-auto rounded-xl border">
                        {result.skipped.map((item) => (
                            <li key={item.reference_no} className="flex flex-col gap-0.5 px-4 py-2.5">
                                <span className="text-title-sm text-on-surface">{item.reference_no}</span>
                                <span className="text-body-md text-on-surface-variant">{item.reason}</span>
                            </li>
                        ))}
                    </ul>
                    <p className="text-body-sm text-on-surface-variant">Perbaiki dari detail konten, atau pilih lagi lalu ulangi.</p>
                </section>
            )}

            <DialogFooter>
                <Button type="button" onClick={onDone}>
                    Selesai
                </Button>
            </DialogFooter>
        </>
    );
}
