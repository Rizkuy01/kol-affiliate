import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { Textarea } from '@/components/ui/textarea';
import { type DeliverableDetail, type DeliverableFormOptions } from '@/types/content';
import { useForm } from '@inertiajs/react';
import { CircleNotchIcon } from '@phosphor-icons/react';
import { type FormEventHandler, useEffect, useMemo } from 'react';

type Props = {
    open: boolean;
    onClose: () => void;
    options: DeliverableFormOptions;
    /** Untuk menambah konten dari tab Konten kerja sama. */
    collaborationUlid?: string;
    /** Untuk mengubah konten yang ada. */
    deliverable?: DeliverableDetail;
};

type Form = {
    platform_id: string;
    content_format_id: string;
    title: string;
    brief: string;
    deadline: string;
    quantity: string;
    draft_url: string;
    content_url: string;
    published_at: string;
};

const today = () => new Date().toLocaleDateString('en-CA');

/** Tambah atau ubah deliverable konten (FR-CNT-01). Jumlah > 1 membuat konten bernomor. */
export default function DeliverableFormDialog({ open, onClose, options, collaborationUlid, deliverable }: Props) {
    const isEdit = deliverable !== undefined;
    const published = deliverable?.status.value === 'published';

    const initial = useMemo<Form>(
        () => ({
            platform_id: deliverable ? String(deliverable.platform_id) : '',
            content_format_id: deliverable ? String(deliverable.content_format_id) : '',
            title: deliverable?.title ?? '',
            brief: deliverable?.brief ?? '',
            deadline: deliverable?.deadline ?? '',
            quantity: '1',
            draft_url: deliverable?.draft_url ?? '',
            content_url: deliverable?.content_url ?? '',
            published_at: deliverable?.published_at ?? '',
        }),
        [deliverable],
    );

    const { data, setData, post, put, processing, errors, clearErrors, transform } = useForm<Form>(initial);

    // Hanya saat dialog dibuka: props halaman dimuat ulang setelah galat validasi.
    useEffect(() => {
        if (!open) return;
        clearErrors();
        setData(initial);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open]);

    const quantity = Math.max(1, Number(data.quantity) || 1);
    const title = data.title.trim() || 'Judul';

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        const options = { preserveScroll: true, onSuccess: () => onClose() };

        // Kolom yang tidak dipakai dikirim kosong: jumlah hanya saat menambah, link tayang hanya untuk konten yang sudah tayang.
        if (isEdit) {
            transform((form) => ({ ...form, quantity: '', ...(published ? {} : { content_url: '', published_at: '' }) }));
            put(route('internal.konten.update', deliverable.ulid), options);
        } else if (collaborationUlid) {
            transform((form) => ({ ...form, content_url: '', published_at: '' }));
            post(route('internal.collaboration.konten.store', collaborationUlid), options);
        }
    };

    return (
        <Dialog open={open} onOpenChange={(value) => !value && !processing && onClose()}>
            <DialogContent className="max-h-[92vh] overflow-y-auto sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle className="font-heading text-headline-sm">{isEdit ? 'Ubah konten' : 'Tambah konten'}</DialogTitle>
                    <DialogDescription className="text-body-md text-on-surface-variant">
                        {isEdit ? deliverable.title : 'Konten yang wajib dibuat talent untuk kerja sama ini.'}
                    </DialogDescription>
                </DialogHeader>

                <form id="deliverable-form" onSubmit={submit} className="flex flex-col gap-4" noValidate>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="flex flex-col gap-1.5">
                            <Label htmlFor="dl-platform" className="text-label-md">
                                Platform
                            </Label>
                            <NativeSelect
                                id="dl-platform"
                                value={data.platform_id}
                                onChange={(e) => setData('platform_id', e.target.value)}
                                aria-invalid={Boolean(errors.platform_id)}
                            >
                                <option value="">Pilih platform</option>
                                {options.platforms.map((option) => (
                                    <option key={option.value} value={option.value}>
                                        {option.label}
                                    </option>
                                ))}
                            </NativeSelect>
                            <InputError message={errors.platform_id} />
                        </div>
                        <div className="flex flex-col gap-1.5">
                            <Label htmlFor="dl-format" className="text-label-md">
                                Format
                            </Label>
                            <NativeSelect
                                id="dl-format"
                                value={data.content_format_id}
                                onChange={(e) => setData('content_format_id', e.target.value)}
                                aria-invalid={Boolean(errors.content_format_id)}
                            >
                                <option value="">Pilih format</option>
                                {options.formats.map((option) => (
                                    <option key={option.value} value={option.value}>
                                        {option.label}
                                    </option>
                                ))}
                            </NativeSelect>
                            <InputError message={errors.content_format_id} />
                        </div>
                    </div>

                    <div className={isEdit ? 'grid gap-4 sm:grid-cols-[1fr_180px]' : 'grid gap-4 sm:grid-cols-[1fr_120px]'}>
                        <div className="flex flex-col gap-1.5">
                            <Label htmlFor="dl-title" className="text-label-md">
                                Judul
                            </Label>
                            <Input
                                id="dl-title"
                                placeholder="mis. Reels review produk"
                                value={data.title}
                                onChange={(e) => setData('title', e.target.value)}
                                aria-invalid={Boolean(errors.title)}
                            />
                            <InputError message={errors.title} />
                        </div>
                        {isEdit ? (
                            <DeadlineField value={data.deadline} onChange={(v) => setData('deadline', v)} error={errors.deadline} />
                        ) : (
                            <div className="flex flex-col gap-1.5">
                                <Label htmlFor="dl-quantity" className="text-label-md">
                                    Jumlah
                                </Label>
                                <Input
                                    id="dl-quantity"
                                    type="number"
                                    min={1}
                                    max={options.maxQuantity}
                                    inputMode="numeric"
                                    value={data.quantity}
                                    onChange={(e) => setData('quantity', e.target.value)}
                                    aria-invalid={Boolean(errors.quantity)}
                                />
                                <InputError message={errors.quantity} />
                            </div>
                        )}
                    </div>
                    {!isEdit && quantity > 1 && (
                        <p className="text-body-sm text-on-surface-variant -mt-2">
                            Dibuat {quantity} konten terpisah: {title} #1, {title} #2{quantity > 2 ? `, … ${title} #${quantity}` : ''}.
                        </p>
                    )}

                    {!isEdit && <DeadlineField value={data.deadline} onChange={(v) => setData('deadline', v)} error={errors.deadline} />}

                    <div className="flex flex-col gap-1.5">
                        <Label htmlFor="dl-brief" className="text-label-md">
                            Brief <span className="text-on-surface-variant font-normal">(opsional)</span>
                        </Label>
                        <Textarea
                            id="dl-brief"
                            rows={4}
                            placeholder="Pesan utama, hal wajib (hashtag, mention, kode promo), dan larangan."
                            value={data.brief}
                            onChange={(e) => setData('brief', e.target.value)}
                            aria-describedby="dl-brief-hint"
                            aria-invalid={Boolean(errors.brief)}
                        />
                        <p id="dl-brief-hint" className="text-body-sm text-on-surface-variant">
                            Nanti tampil untuk talent di portal.
                        </p>
                        <InputError message={errors.brief} />
                    </div>

                    {isEdit && (
                        <div className="flex flex-col gap-1.5">
                            <Label htmlFor="dl-draft" className="text-label-md">
                                Link draft <span className="text-on-surface-variant font-normal">(opsional)</span>
                            </Label>
                            <Input
                                id="dl-draft"
                                type="url"
                                inputMode="url"
                                placeholder="https://drive.google.com/…"
                                value={data.draft_url}
                                onChange={(e) => setData('draft_url', e.target.value)}
                                aria-invalid={Boolean(errors.draft_url)}
                            />
                            <InputError message={errors.draft_url} />
                        </div>
                    )}

                    {published && (
                        <div className="grid gap-4 sm:grid-cols-[1fr_180px]">
                            <div className="flex flex-col gap-1.5">
                                <Label htmlFor="dl-url" className="text-label-md">
                                    Link konten
                                </Label>
                                <Input
                                    id="dl-url"
                                    type="url"
                                    inputMode="url"
                                    value={data.content_url}
                                    onChange={(e) => setData('content_url', e.target.value)}
                                    aria-invalid={Boolean(errors.content_url)}
                                />
                                <InputError message={errors.content_url} />
                            </div>
                            <div className="flex flex-col gap-1.5">
                                <Label htmlFor="dl-published" className="text-label-md">
                                    Tanggal tayang
                                </Label>
                                <Input
                                    id="dl-published"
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
                </form>

                <DialogFooter>
                    <Button type="button" variant="outline" onClick={onClose} disabled={processing}>
                        Batal
                    </Button>
                    <Button type="submit" form="deliverable-form" disabled={processing}>
                        {processing && <CircleNotchIcon className="animate-spin" />}
                        {isEdit ? 'Simpan perubahan' : quantity > 1 ? `Tambah ${quantity} konten` : 'Tambah konten'}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

function DeadlineField({ value, onChange, error }: { value: string; onChange: (value: string) => void; error?: string }) {
    return (
        <div className="flex flex-col gap-1.5">
            <Label htmlFor="dl-deadline" className="text-label-md">
                Deadline
            </Label>
            <Input id="dl-deadline" type="date" value={value} onChange={(e) => onChange(e.target.value)} aria-invalid={Boolean(error)} />
            <InputError message={error} />
        </div>
    );
}
