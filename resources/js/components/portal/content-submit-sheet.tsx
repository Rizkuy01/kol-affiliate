import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle } from '@/components/ui/sheet';
import { Textarea } from '@/components/ui/textarea';
import { type PortalDeliverable } from '@/types/portal';
import { useForm } from '@inertiajs/react';
import { CircleNotchIcon, ClipboardTextIcon, PaperPlaneTiltIcon } from '@phosphor-icons/react';
import { useEffect, type FormEventHandler } from 'react';

function today(): string {
    return new Date().toLocaleDateString('sv-SE');
}

const COPY = {
    draft: {
        title: 'Kirim link draft',
        description: 'Tempel link draft (Google Drive, Dropbox, atau link lain yang bisa dibuka tim). Konten akan langsung direview.',
        label: 'Link draft',
        placeholder: 'https://drive.google.com/...',
        notePlaceholder: 'mis. versi 2 sudah menambahkan kode promo',
        submit: 'Kirim draft',
    },
    final: {
        title: 'Kirim link konten tayang',
        description: 'Tempel link postingan yang sudah tayang. Tim akan mengecek lalu menandainya Tayang.',
        label: 'Link postingan',
        placeholder: 'https://www.instagram.com/reel/...',
        notePlaceholder: 'mis. caption sudah memakai hashtag campaign',
        submit: 'Kirim link',
    },
} as const;

/** Lembar bawah untuk mengirim draft atau link konten tayang (FR-PTL-07). */
export default function ContentSubmitSheet({
    deliverable,
    type,
    open,
    onClose,
}: {
    deliverable: PortalDeliverable;
    type: 'draft' | 'final';
    open: boolean;
    onClose: () => void;
}) {
    const copy = COPY[type];
    // Clipboard hanya tersedia di HTTPS dan tidak di semua browser (mis. Firefox Android).
    const canPaste = typeof navigator !== 'undefined' && typeof navigator.clipboard?.readText === 'function';
    const id = `${type}-${deliverable.ulid}`;
    const { data, setData, post, processing, errors, clearErrors, reset } = useForm({ url: '', published_at: today(), note: '' });

    useEffect(() => {
        if (!open) return;
        clearErrors();
        reset();
        setData('published_at', today());
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open]);

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        const url = route(type === 'draft' ? 'portal.konten.draft' : 'portal.konten.tayang', deliverable.ulid);
        post(url, { preserveScroll: true, onSuccess: () => onClose() });
    };

    const paste = async () => {
        try {
            const text = (await navigator.clipboard.readText()).trim();
            if (text) setData('url', text);
        } catch {
            // Izin clipboard ditolak: talent tetap bisa menempel manual.
        }
    };

    return (
        <Sheet open={open} onOpenChange={(value) => !value && !processing && onClose()}>
            <SheetContent
                side="bottom"
                className="mx-auto flex max-h-[92dvh] max-w-lg flex-col gap-5 overflow-y-auto rounded-t-3xl px-5 pt-6 pb-[max(1.25rem,env(safe-area-inset-bottom))]"
            >
                <SheetHeader className="text-left">
                    <SheetTitle className="font-heading text-headline-sm text-on-surface pr-8">{copy.title}</SheetTitle>
                    <SheetDescription className="text-body-md text-on-surface-variant">{copy.description}</SheetDescription>
                </SheetHeader>

                <form id={id} onSubmit={submit} className="flex flex-col gap-4" noValidate>
                    <div className="flex flex-col gap-1.5">
                        <Label htmlFor={`${id}-url`} className="text-label-lg">
                            {copy.label}
                        </Label>
                        <div className="flex gap-2">
                            <Input
                                id={`${id}-url`}
                                type="url"
                                inputMode="url"
                                autoComplete="off"
                                className="h-12 min-w-0 flex-1 text-base"
                                placeholder={copy.placeholder}
                                value={data.url}
                                onChange={(e) => setData('url', e.target.value)}
                                aria-invalid={Boolean(errors.url)}
                                required
                            />
                            {canPaste && (
                                <Button type="button" variant="outline" className="h-12" onClick={paste}>
                                    <ClipboardTextIcon />
                                    Tempel
                                </Button>
                            )}
                        </div>
                        <InputError message={errors.url} />
                    </div>

                    {type === 'final' && (
                        <div className="flex flex-col gap-1.5">
                            <Label htmlFor={`${id}-date`} className="text-label-lg">
                                Tanggal tayang
                            </Label>
                            <Input
                                id={`${id}-date`}
                                type="date"
                                className="h-12 text-base"
                                value={data.published_at}
                                max={today()}
                                onChange={(e) => setData('published_at', e.target.value)}
                                aria-invalid={Boolean(errors.published_at)}
                                required
                            />
                            <InputError message={errors.published_at} />
                        </div>
                    )}

                    <div className="flex flex-col gap-1.5">
                        <Label htmlFor={`${id}-note`} className="text-label-lg">
                            Catatan <span className="text-on-surface-variant font-normal">(opsional)</span>
                        </Label>
                        <Textarea
                            id={`${id}-note`}
                            rows={3}
                            className="text-base"
                            placeholder={copy.notePlaceholder}
                            value={data.note}
                            onChange={(e) => setData('note', e.target.value)}
                            maxLength={1000}
                        />
                        <InputError message={errors.note} />
                    </div>
                </form>

                <div className="flex flex-col gap-2">
                    <Button type="submit" form={id} className="h-12 text-base" disabled={processing}>
                        {processing ? <CircleNotchIcon className="animate-spin" /> : <PaperPlaneTiltIcon />}
                        {copy.submit}
                    </Button>
                    <Button type="button" variant="ghost" className="h-11" onClick={onClose} disabled={processing}>
                        Batal
                    </Button>
                </div>
            </SheetContent>
        </Sheet>
    );
}
