import ConfirmDialog from '@/components/confirm-dialog';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { formatFileSize } from '@/lib/format';
import { cn } from '@/lib/utils';
import { type ImageRules, type ProductImage } from '@/types/product';
import { router, usePage } from '@inertiajs/react';
import { CaretLeftIcon, CaretRightIcon, CircleNotchIcon, ImageSquareIcon, StarIcon, TrashIcon } from '@phosphor-icons/react';
import { useEffect, useMemo, useRef, useState, type ReactNode } from 'react';
import ProductImageFrame from './product-image-frame';

/** Pesan error pertama untuk `images` atau `images.N`. */
export function imageError(errors: Record<string, string | undefined>): string | undefined {
    return errors.images ?? Object.entries(errors).find(([key]) => key.startsWith('images.'))?.[1];
}

/** Pindahkan elemen pada indeks `from` ke indeks `to`. */
function move<T>(items: T[], from: number, to: number): T[] {
    const next = [...items];
    const [item] = next.splice(from, 1);
    next.splice(to, 0, item);
    return next;
}

function Hint({ rules, count }: { rules: ImageRules; count: number }) {
    return (
        <p className="text-body-sm text-on-surface-variant">
            JPG, PNG, atau WebP, maksimal {rules.max_size_mb} MB per gambar, {rules.max_images} gambar per produk ({count}/{rules.max_images}). Gambar
            pertama menjadi gambar utama.
        </p>
    );
}

/** Kotak gambar dengan tombol urutkan, jadikan utama, dan hapus. */
function ImageTile({
    src,
    name,
    meta,
    index,
    total,
    disabled,
    onMove,
    onRemove,
}: {
    src: string;
    name: string;
    meta: string;
    index: number;
    total: number;
    disabled?: boolean;
    onMove: (from: number, to: number) => void;
    onRemove: () => void;
}) {
    const isCover = index === 0;

    return (
        <li
            className={cn(
                'group bg-surface-container-lowest relative flex flex-col overflow-hidden rounded-xl border',
                isCover ? 'border-primary ring-primary/20 ring-2' : 'border-outline-variant',
            )}
        >
            <div className="relative aspect-square">
                <ProductImageFrame src={src} alt={name} className="size-full" />
                {isCover && (
                    <span className="bg-primary text-label-sm text-on-primary absolute top-2 left-2 inline-flex items-center gap-1 rounded-full px-2 py-0.5">
                        <StarIcon weight="fill" className="size-3" aria-hidden="true" />
                        Utama
                    </span>
                )}
            </div>
            <div className="flex flex-col gap-1.5 p-2">
                <p className="text-body-sm text-on-surface truncate" title={name}>
                    {name}
                </p>
                <p className="text-body-sm text-on-surface-variant -mt-1">{meta}</p>
                <div className="flex items-center gap-0.5">
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon-sm"
                        aria-label={`Geser ${name} ke kiri`}
                        disabled={disabled || index === 0}
                        onClick={() => onMove(index, index - 1)}
                    >
                        <CaretLeftIcon />
                    </Button>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon-sm"
                        aria-label={`Geser ${name} ke kanan`}
                        disabled={disabled || index === total - 1}
                        onClick={() => onMove(index, index + 1)}
                    >
                        <CaretRightIcon />
                    </Button>
                    {!isCover && (
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon-sm"
                            aria-label={`Jadikan ${name} gambar utama`}
                            title="Jadikan gambar utama"
                            disabled={disabled}
                            onClick={() => onMove(index, 0)}
                        >
                            <StarIcon />
                        </Button>
                    )}
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon-sm"
                        className="text-error ml-auto"
                        aria-label={`Hapus ${name}`}
                        disabled={disabled}
                        onClick={onRemove}
                    >
                        <TrashIcon />
                    </Button>
                </div>
            </div>
        </li>
    );
}

function AddTile({
    onFiles,
    accept,
    disabled,
    children,
}: {
    onFiles: (files: File[]) => void;
    accept: string;
    disabled?: boolean;
    children: ReactNode;
}) {
    const input = useRef<HTMLInputElement>(null);

    return (
        <li>
            <button
                type="button"
                disabled={disabled}
                onClick={() => input.current?.click()}
                className="border-outline-variant text-on-surface-variant hover:border-primary hover:text-primary focus-visible:ring-primary flex aspect-square w-full cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed transition-colors focus-visible:ring-2 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
            >
                {children}
            </button>
            <input
                ref={input}
                type="file"
                multiple
                accept={accept}
                className="sr-only"
                tabIndex={-1}
                aria-hidden="true"
                onChange={(e) => {
                    onFiles(Array.from(e.target.files ?? []));
                    e.target.value = '';
                }}
            />
        </li>
    );
}

/** Pilih gambar untuk produk baru; dikirim bersama form (field `images`). */
export function NewImagePicker({
    files,
    onChange,
    rules,
    error,
}: {
    files: File[];
    onChange: (files: File[]) => void;
    rules: ImageRules;
    error?: string;
}) {
    const previews = useMemo(() => files.map((file) => URL.createObjectURL(file)), [files]);

    useEffect(() => () => previews.forEach((url) => URL.revokeObjectURL(url)), [previews]);

    const add = (picked: File[]) => onChange([...files, ...picked].slice(0, rules.max_images));

    return (
        <div className="flex flex-col gap-3">
            <ul className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                {files.map((file, index) => (
                    <ImageTile
                        key={`${file.name}-${file.lastModified}-${index}`}
                        src={previews[index]}
                        name={file.name}
                        meta={formatFileSize(file.size)}
                        index={index}
                        total={files.length}
                        onMove={(from, to) => onChange(move(files, from, to))}
                        onRemove={() => onChange(files.filter((_, i) => i !== index))}
                    />
                ))}
                {files.length < rules.max_images && (
                    <AddTile onFiles={add} accept={rules.accept}>
                        <ImageSquareIcon className="size-6" aria-hidden="true" />
                        <span className="text-label-md">Pilih gambar</span>
                    </AddTile>
                )}
            </ul>
            <Hint rules={rules} count={files.length} />
            <InputError message={error} />
        </div>
    );
}

/** Kelola gambar produk yang sudah ada; setiap aksi langsung tersimpan. */
export function ImageManager({ productUlid, images, rules }: { productUlid: string; images: ProductImage[]; rules: ImageRules }) {
    const { errors } = usePage<{ errors: Record<string, string> }>().props;
    const [busy, setBusy] = useState(false);
    const [deleting, setDeleting] = useState<ProductImage | null>(null);

    const options = {
        preserveScroll: true,
        preserveState: true,
        onStart: () => setBusy(true),
        onFinish: () => setBusy(false),
    };

    const upload = (files: File[]) => {
        if (files.length === 0) return;
        router.post(route('internal.produk.gambar.store', productUlid), { images: files }, { ...options, forceFormData: true });
    };

    const reorder = (from: number, to: number) => {
        router.put(route('internal.produk.gambar.reorder', productUlid), { order: move(images, from, to).map((image) => image.ulid) }, options);
    };

    const destroy = () => {
        if (!deleting) return;
        router.delete(route('internal.produk.gambar.destroy', [productUlid, deleting.ulid]), {
            ...options,
            onFinish: () => {
                setBusy(false);
                setDeleting(null);
            },
        });
    };

    return (
        <div className="flex flex-col gap-3">
            <ul className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5" aria-busy={busy}>
                {images.map((image, index) => (
                    <ImageTile
                        key={image.ulid}
                        src={image.url}
                        name={image.original_name}
                        meta={[image.width && image.height ? `${image.width}×${image.height}` : null, formatFileSize(image.size_bytes)]
                            .filter(Boolean)
                            .join(' · ')}
                        index={index}
                        total={images.length}
                        disabled={busy}
                        onMove={reorder}
                        onRemove={() => setDeleting(image)}
                    />
                ))}
                {images.length < rules.max_images && (
                    <AddTile onFiles={upload} accept={rules.accept} disabled={busy}>
                        {busy ? (
                            <CircleNotchIcon className="size-6 animate-spin" aria-hidden="true" />
                        ) : (
                            <ImageSquareIcon className="size-6" aria-hidden="true" />
                        )}
                        <span className="text-label-md">{busy ? 'Menyimpan…' : 'Unggah gambar'}</span>
                    </AddTile>
                )}
            </ul>
            <Hint rules={rules} count={images.length} />
            <InputError message={imageError(errors) ?? errors.order} />

            <ConfirmDialog
                open={deleting !== null}
                onOpenChange={(open) => !open && !busy && setDeleting(null)}
                processing={busy}
                destructive
                title="Hapus gambar?"
                description={
                    <>
                        <strong>{deleting?.original_name}</strong> akan dihapus permanen dari produk ini.
                    </>
                }
                confirmLabel="Hapus"
                onConfirm={destroy}
            />
        </div>
    );
}
