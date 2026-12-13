import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { cn } from '@/lib/utils';
import { type DeliverableDetail, type DeliverableStatus, type DeliverableStatusValue } from '@/types/content';
import { useForm } from '@inertiajs/react';
import { CircleNotchIcon, WarningIcon } from '@phosphor-icons/react';
import { type FormEventHandler, useEffect } from 'react';

type Props = {
    open: boolean;
    onClose: () => void;
    deliverable: DeliverableDetail;
    nextStatuses: DeliverableStatus[];
    isFinal: boolean;
};

type Form = {
    status: DeliverableStatusValue | '';
    note: string;
    draft_url: string;
    content_url: string;
    published_at: string;
};

const today = () => new Date().toLocaleDateString('en-CA');

/** Penjelasan singkat tiap status tujuan (konten wajib disetujui sebelum tayang). */
export const DELIVERABLE_HINTS: Partial<Record<DeliverableStatusValue, string>> = {
    not_started: 'Konten belum mulai dikerjakan talent.',
    in_progress: 'Talent sedang membuat konten.',
    in_review: 'Draft sudah dikirim talent dan perlu dicek tim.',
    revision_required: 'Draft dikembalikan ke talent. Catatan revisi wajib diisi.',
    approved: 'Draft lolos review dan boleh tayang.',
    scheduled: 'Konten sudah dijadwalkan tayang.',
    published: 'Konten sudah tayang. Link dan tanggal tayang wajib diisi.',
    cancelled: 'Konten tidak jadi dibuat.',
};

/** Ubah status satu konten (FR-CNT-02..04). */
export default function DeliverableStatusDialog({ open, onClose, deliverable, nextStatuses, isFinal }: Props) {
    const { data, setData, post, processing, errors, clearErrors, transform } = useForm<Form>({
        status: '',
        note: '',
        draft_url: '',
        content_url: '',
        published_at: '',
    });

    useEffect(() => {
        if (!open) return;
        clearErrors();
        setData({
            status: nextStatuses.length === 1 ? nextStatuses[0].value : '',
            note: '',
            draft_url: deliverable.draft_url ?? '',
            content_url: deliverable.content_url ?? '',
            published_at: deliverable.published_at ?? today(),
        });
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open]);

    const target = data.status;
    const reviewing = target === 'in_review';
    const publishing = target === 'published';
    const revising = target === 'revision_required';
    const noteRequired = isFinal || revising;

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        transform((form) => ({
            ...form,
            draft_url: reviewing ? form.draft_url : '',
            content_url: publishing ? form.content_url : '',
            published_at: publishing ? form.published_at : '',
        }));
        post(route('internal.konten.status', deliverable.ulid), { preserveScroll: true, onSuccess: () => onClose() });
    };

    return (
        <Dialog open={open} onOpenChange={(value) => !value && !processing && onClose()}>
            <DialogContent className="max-h-[92vh] overflow-y-auto sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle className="font-heading text-headline-sm">{isFinal ? 'Koreksi status' : 'Ubah status'}</DialogTitle>
                    <DialogDescription className="text-body-md text-on-surface-variant">
                        {deliverable.title} · saat ini{' '}
                        <Badge variant={deliverable.status.badge} dot>
                            {deliverable.status.label}
                        </Badge>
                    </DialogDescription>
                </DialogHeader>

                {isFinal && (
                    <div className="bg-warning-container text-on-warning-container text-body-md flex gap-2.5 rounded-xl px-4 py-3">
                        <WarningIcon className="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                        <p>Status ini sudah final. Koreksi hanya untuk memperbaiki kesalahan pencatatan dan wajib disertai alasan.</p>
                    </div>
                )}

                <form id="deliverable-status-form" onSubmit={submit} className="flex flex-col gap-4" noValidate>
                    <StatusChoices options={nextStatuses} value={target} onChange={(value) => setData('status', value)} error={errors.status} />

                    {reviewing && (
                        <UrlField
                            id="ds-draft"
                            label="Link draft"
                            optional
                            placeholder="https://drive.google.com/…"
                            value={data.draft_url}
                            onChange={(v) => setData('draft_url', v)}
                            error={errors.draft_url}
                        />
                    )}

                    {publishing && (
                        <div className="grid gap-4 sm:grid-cols-[1fr_170px]">
                            <UrlField
                                id="ds-url"
                                label="Link konten"
                                placeholder="https://www.instagram.com/reel/…"
                                value={data.content_url}
                                onChange={(v) => setData('content_url', v)}
                                error={errors.content_url}
                            />
                            <div className="flex flex-col gap-1.5">
                                <Label htmlFor="ds-published" className="text-label-md">
                                    Tanggal tayang
                                </Label>
                                <Input
                                    id="ds-published"
                                    type="date"
                                    max={today()}
                                    value={data.published_at}
                                    onChange={(e) => setData('published_at', e.target.value)}
                                    aria-invalid={Boolean(errors.published_at)}
                                />
                                <InputError message={errors.published_at} />
                            </div>
                        </div>
                    )}

                    <div className="flex flex-col gap-1.5">
                        <Label htmlFor="ds-note" className="text-label-md">
                            {isFinal ? 'Alasan koreksi' : revising ? 'Catatan revisi untuk talent' : 'Catatan'}{' '}
                            {!noteRequired && <span className="text-on-surface-variant font-normal">(opsional)</span>}
                        </Label>
                        <Textarea
                            id="ds-note"
                            rows={revising ? 3 : 2}
                            placeholder={
                                isFinal
                                    ? 'mis. postingan dihapus talent'
                                    : revising
                                      ? 'mis. logo produk belum terlihat jelas di awal video'
                                      : 'mis. draft diterima lewat WhatsApp'
                            }
                            value={data.note}
                            onChange={(e) => setData('note', e.target.value)}
                            aria-describedby={revising ? 'ds-note-hint' : undefined}
                            aria-invalid={Boolean(errors.note)}
                        />
                        {revising && (
                            <p id="ds-note-hint" className="text-body-sm text-on-surface-variant">
                                Disimpan sebagai catatan untuk talent dan nanti tampil di portal.
                            </p>
                        )}
                        <InputError message={errors.note} />
                    </div>
                </form>

                <DialogFooter>
                    <Button type="button" variant="outline" onClick={onClose} disabled={processing}>
                        Batal
                    </Button>
                    <Button
                        type="submit"
                        form="deliverable-status-form"
                        disabled={processing || target === '' || (noteRequired && data.note.trim() === '')}
                    >
                        {processing && <CircleNotchIcon className="animate-spin" />}
                        Simpan status
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

export function StatusChoices({
    options,
    value,
    onChange,
    error,
}: {
    options: DeliverableStatus[];
    value: DeliverableStatusValue | '';
    onChange: (value: DeliverableStatusValue) => void;
    error?: string;
}) {
    return (
        <fieldset className="flex flex-col gap-2">
            <legend className="text-label-md mb-1.5">Status baru</legend>
            <div className="grid gap-2 sm:grid-cols-2">
                {options.map((option) => (
                    <label
                        key={option.value}
                        className={cn(
                            'border-outline-variant has-[:focus-visible]:ring-ring flex cursor-pointer items-start gap-3 rounded-xl border px-4 py-3 transition-colors has-[:focus-visible]:ring-2',
                            value === option.value ? 'border-primary bg-primary-soft/40' : 'hover:bg-surface-container-low',
                        )}
                    >
                        <input
                            type="radio"
                            name="status"
                            value={option.value}
                            checked={value === option.value}
                            onChange={() => onChange(option.value)}
                            className="accent-primary mt-1"
                        />
                        <span className="flex flex-col gap-0.5">
                            <Badge variant={option.badge} dot className="self-start">
                                {option.label}
                            </Badge>
                            {DELIVERABLE_HINTS[option.value] && (
                                <span className="text-body-sm text-on-surface-variant">{DELIVERABLE_HINTS[option.value]}</span>
                            )}
                        </span>
                    </label>
                ))}
            </div>
            <InputError message={error} />
        </fieldset>
    );
}

function UrlField({
    id,
    label,
    optional = false,
    placeholder,
    value,
    onChange,
    error,
}: {
    id: string;
    label: string;
    optional?: boolean;
    placeholder: string;
    value: string;
    onChange: (value: string) => void;
    error?: string;
}) {
    return (
        <div className="flex flex-col gap-1.5">
            <Label htmlFor={id} className="text-label-md">
                {label} {optional && <span className="text-on-surface-variant font-normal">(opsional)</span>}
            </Label>
            <Input
                id={id}
                type="url"
                inputMode="url"
                placeholder={placeholder}
                value={value}
                onChange={(e) => onChange(e.target.value)}
                aria-invalid={Boolean(error)}
            />
            <InputError message={error} />
        </div>
    );
}
