import InitialsAvatar from '@/components/initials-avatar';
import { Input } from '@/components/ui/input';
import { requestJson } from '@/lib/http';
import { cn } from '@/lib/utils';
import { type TalentOption } from '@/types/collaboration';
import { CircleNotchIcon, MagnifyingGlassIcon, UserPlusIcon, XIcon } from '@phosphor-icons/react';
import { useEffect, useId, useRef, useState, type KeyboardEvent } from 'react';

interface Props {
    id: string;
    value: TalentOption | null;
    onChange: (talent: TalentOption | null) => void;
    /** Tampilkan opsi "Tambah talent baru" (FR-COL-02). */
    onCreateNew?: (name: string) => void;
    invalid?: boolean;
    disabled?: boolean;
}

/**
 * Pilih talent dengan pencarian di server (FR-COL-01). Mencari di seluruh data
 * talent: nama, kontak, akun sosial, niche, dan lainnya.
 */
export default function TalentPicker({ id, value, onChange, onCreateNew, invalid, disabled }: Props) {
    const listId = useId();
    const [query, setQuery] = useState('');
    const [open, setOpen] = useState(false);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [results, setResults] = useState<TalentOption[]>([]);
    const [active, setActive] = useState(0);
    const inputRef = useRef<HTMLInputElement>(null);

    useEffect(() => {
        if (!open) return;

        const controller = new AbortController();
        const timer = window.setTimeout(() => {
            setLoading(true);
            setError(null);
            requestJson<TalentOption[]>(`${route('internal.talent.lookup')}?q=${encodeURIComponent(query)}`, { signal: controller.signal })
                .then((data) => {
                    setResults(data);
                    setActive(0);
                })
                .catch((e: unknown) => {
                    if (!(e instanceof DOMException && e.name === 'AbortError')) setError('Gagal memuat data talent.');
                })
                .finally(() => setLoading(false));
        }, 250);

        return () => {
            window.clearTimeout(timer);
            controller.abort();
        };
    }, [query, open]);

    const choose = (talent: TalentOption) => {
        onChange(talent);
        setOpen(false);
        setQuery('');
    };

    const optionCount = results.length + (onCreateNew ? 1 : 0);

    const onKeyDown = (e: KeyboardEvent<HTMLInputElement>) => {
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            setOpen(true);
            setActive((i) => Math.min(i + 1, optionCount - 1));
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            setActive((i) => Math.max(i - 1, 0));
        } else if (e.key === 'Enter' && open) {
            e.preventDefault();
            if (active < results.length) choose(results[active]);
            else if (onCreateNew) {
                setOpen(false);
                onCreateNew(query);
            }
        } else if (e.key === 'Escape') {
            setOpen(false);
        }
    };

    if (value) {
        return (
            <div className="border-outline-input bg-surface-container-lowest flex items-center gap-3 rounded border px-3 py-2">
                <InitialsAvatar name={value.name} size="sm" />
                <div className="min-w-0 flex-1">
                    <p className="text-title-sm text-on-surface truncate">{value.name}</p>
                    <p className="text-body-sm text-on-surface-variant">
                        {[value.type_label, value.username].filter(Boolean).join(' · ') || 'Tipe belum diatur'}
                    </p>
                </div>
                {!disabled && (
                    <button
                        type="button"
                        onClick={() => {
                            onChange(null);
                            window.setTimeout(() => inputRef.current?.focus(), 0);
                        }}
                        className="text-on-surface-variant hover:bg-surface-container hover:text-on-surface rounded-full p-1.5"
                        aria-label={`Ganti talent ${value.name}`}
                    >
                        <XIcon className="size-4" />
                    </button>
                )}
            </div>
        );
    }

    return (
        <div className="relative">
            <MagnifyingGlassIcon
                className="text-on-surface-variant pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2"
                aria-hidden="true"
            />
            <Input
                ref={inputRef}
                id={id}
                role="combobox"
                aria-expanded={open}
                aria-controls={listId}
                aria-autocomplete="list"
                aria-activedescendant={open && optionCount > 0 ? `${listId}-${active}` : undefined}
                aria-invalid={invalid}
                autoComplete="off"
                placeholder="Cari nama, username, email, atau telepon talent"
                className="pl-9"
                value={query}
                onChange={(e) => {
                    setQuery(e.target.value);
                    setOpen(true);
                }}
                onFocus={() => setOpen(true)}
                onBlur={() => window.setTimeout(() => setOpen(false), 150)}
                onKeyDown={onKeyDown}
            />
            {loading && (
                <CircleNotchIcon
                    className="text-on-surface-variant absolute top-1/2 right-3 size-4 -translate-y-1/2 animate-spin"
                    aria-hidden="true"
                />
            )}

            {open && (
                <ul
                    id={listId}
                    role="listbox"
                    className="bg-surface-container-lowest border-outline-variant absolute inset-x-0 top-full z-30 mt-1.5 max-h-80 overflow-y-auto rounded-xl border p-1.5 shadow-[var(--shadow-raised)]"
                >
                    {error && <li className="text-body-sm text-error px-3 py-2">{error}</li>}
                    {!error && !loading && results.length === 0 && (
                        <li className="text-body-sm text-on-surface-variant px-3 py-2">
                            {query ? `Tidak ada talent yang cocok dengan "${query}".` : 'Belum ada data talent.'}
                        </li>
                    )}
                    {results.map((talent, index) => (
                        <li
                            key={talent.id}
                            id={`${listId}-${index}`}
                            role="option"
                            aria-selected={index === active}
                            onMouseDown={(e) => e.preventDefault()}
                            onClick={() => choose(talent)}
                            onMouseEnter={() => setActive(index)}
                            className={cn(
                                'flex cursor-pointer items-center gap-3 rounded-lg px-3 py-2',
                                index === active && 'bg-surface-container-low',
                            )}
                        >
                            <InitialsAvatar name={talent.name} size="sm" />
                            <span className="min-w-0 flex-1">
                                <span className="text-title-sm text-on-surface block truncate">{talent.name}</span>
                                <span className="text-body-sm text-on-surface-variant block truncate">
                                    {[talent.type_label, talent.username, talent.status_label].filter(Boolean).join(' · ')}
                                </span>
                            </span>
                        </li>
                    ))}
                    {onCreateNew && (
                        <li
                            id={`${listId}-${results.length}`}
                            role="option"
                            aria-selected={active === results.length}
                            onMouseDown={(e) => e.preventDefault()}
                            onClick={() => {
                                setOpen(false);
                                onCreateNew(query);
                            }}
                            onMouseEnter={() => setActive(results.length)}
                            className={cn(
                                'text-primary border-outline-variant mt-1 flex cursor-pointer items-center gap-2 rounded-lg border-t px-3 py-2.5',
                                active === results.length && 'bg-primary-soft/50',
                            )}
                        >
                            <UserPlusIcon className="size-4" aria-hidden="true" />
                            <span className="text-label-lg">{query ? `Tambah talent baru "${query}"` : 'Tambah talent baru'}</span>
                        </li>
                    )}
                </ul>
            )}
        </div>
    );
}
