import { Badge, type BadgeProps } from '@/components/ui/badge';
import { Dialog, DialogContent, DialogDescription, DialogTitle } from '@/components/ui/dialog';
import { useCan } from '@/hooks/use-can';
import { requestJson } from '@/lib/http';
import { cn } from '@/lib/utils';
import { router } from '@inertiajs/react';
import { CircleNotchIcon, HandshakeIcon, MagnifyingGlassIcon, UserIcon } from '@phosphor-icons/react';
import { useEffect, useId, useMemo, useRef, useState, type KeyboardEvent } from 'react';

interface TalentHit {
    ulid: string;
    name: string;
    detail: string | null;
    status_label: string;
    status_badge: BadgeProps['variant'];
}

interface CollaborationHit {
    ulid: string;
    reference_no: string;
    talent: string | null;
    status_label: string;
    status_badge: BadgeProps['variant'];
}

/** null: kelompok tidak boleh dilihat pengguna ini. */
interface SearchResponse {
    talents: TalentHit[] | null;
    collaborations: CollaborationHit[] | null;
}

interface Option {
    key: string;
    href: string;
    group: 'talent' | 'collaboration' | 'all';
    title: string;
    detail: string | null;
    status?: { label: string; badge: BadgeProps['variant'] };
}

const MIN_LENGTH = 2;

/**
 * Pencarian global di header (FR-DAT-01): talent dan kerja sama dari halaman mana pun.
 * Ctrl/⌘+K membuka dialog; panah atas/bawah memilih, Enter membuka hasil.
 */
export default function GlobalSearch() {
    const can = useCan();
    const canTalent = can('talents.view');
    const canCollaboration = can('collaborations.view');
    const [open, setOpen] = useState(false);

    useEffect(() => {
        if (!canTalent && !canCollaboration) return;

        const onKey = (e: globalThis.KeyboardEvent) => {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                setOpen(true);
            }
        };
        window.addEventListener('keydown', onKey);

        return () => window.removeEventListener('keydown', onKey);
    }, [canTalent, canCollaboration]);

    if (!canTalent && !canCollaboration) return null;

    const label = canTalent && canCollaboration ? 'Cari talent atau kerja sama' : canTalent ? 'Cari talent' : 'Cari kerja sama';
    const isMac = typeof navigator !== 'undefined' && /Mac|iPhone|iPad/.test(navigator.platform);

    return (
        <>
            {/* Desktop: tampil seperti kolom pencarian. */}
            <button
                type="button"
                onClick={() => setOpen(true)}
                className="border-outline-input bg-surface-container-lowest text-on-surface-variant hover:border-outline text-body-md hidden h-10 w-72 items-center gap-2.5 rounded border px-3 text-left shadow-[0_1px_2px_rgba(15,40,55,0.05)] transition-colors md:flex"
                aria-haspopup="dialog"
            >
                <MagnifyingGlassIcon className="size-4 shrink-0" aria-hidden="true" />
                <span className="min-w-0 flex-1 truncate">{label}</span>
                <kbd className="text-label-sm border-outline-variant bg-surface-container-low rounded border px-1.5 py-0.5 font-sans">
                    {isMac ? '⌘' : 'Ctrl'} K
                </kbd>
            </button>
            {/* Ponsel: tombol ikon. */}
            <button
                type="button"
                onClick={() => setOpen(true)}
                className="text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface flex size-10 items-center justify-center rounded md:hidden"
                aria-label={label}
                aria-haspopup="dialog"
            >
                <MagnifyingGlassIcon className="size-5" />
            </button>

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="bg-surface-container-lowest top-0 flex h-svh max-w-none translate-y-0 flex-col gap-0 overflow-hidden p-0 sm:top-[12vh] sm:h-auto sm:max-h-[70vh] sm:max-w-xl sm:rounded-xl">
                    <DialogTitle className="sr-only">{label}</DialogTitle>
                    <DialogDescription className="sr-only">
                        Ketik minimal {MIN_LENGTH} huruf. Gunakan panah atas dan bawah untuk memilih, lalu Enter untuk membuka.
                    </DialogDescription>
                    {open && <SearchPanel label={label} canTalent={canTalent} canCollaboration={canCollaboration} onDone={() => setOpen(false)} />}
                </DialogContent>
            </Dialog>
        </>
    );
}

function SearchPanel({
    label,
    canTalent,
    canCollaboration,
    onDone,
}: {
    label: string;
    canTalent: boolean;
    canCollaboration: boolean;
    onDone: () => void;
}) {
    const listId = useId();
    const [query, setQuery] = useState('');
    const [data, setData] = useState<SearchResponse | null>(null);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [active, setActive] = useState(0);
    const listRef = useRef<HTMLDivElement>(null);
    const term = query.trim();

    useEffect(() => {
        if (term.length < MIN_LENGTH) {
            setData(null);
            setLoading(false);
            return;
        }

        const controller = new AbortController();
        const timer = window.setTimeout(() => {
            setLoading(true);
            setError(null);
            requestJson<SearchResponse>(`${route('internal.cari')}?q=${encodeURIComponent(term)}`, { signal: controller.signal })
                .then((response) => {
                    setData(response);
                    setActive(0);
                })
                .catch((e: unknown) => {
                    if (!(e instanceof DOMException && e.name === 'AbortError')) setError('Pencarian gagal. Coba lagi.');
                })
                .finally(() => setLoading(false));
        }, 250);

        return () => {
            window.clearTimeout(timer);
            controller.abort();
        };
    }, [term]);

    const groups = useMemo(() => {
        const result: { title: string; icon: typeof UserIcon; options: Option[] }[] = [];
        if (!data || term.length < MIN_LENGTH) return result;

        if (data.talents && data.talents.length > 0) {
            result.push({
                title: 'Talent',
                icon: UserIcon,
                options: data.talents.map((t) => ({
                    key: `t-${t.ulid}`,
                    href: route('internal.talent.show', t.ulid),
                    group: 'talent',
                    title: t.name,
                    detail: t.detail,
                    status: { label: t.status_label, badge: t.status_badge },
                })),
            });
        }
        if (data.collaborations && data.collaborations.length > 0) {
            result.push({
                title: 'Kerja sama',
                icon: HandshakeIcon,
                options: data.collaborations.map((c) => ({
                    key: `c-${c.ulid}`,
                    href: route('internal.collaboration.show', c.ulid),
                    group: 'collaboration',
                    title: c.reference_no,
                    detail: c.talent,
                    status: { label: c.status_label, badge: c.status_badge },
                })),
            });
        }

        const all: Option[] = [];
        if (canTalent) {
            all.push({
                key: 'all-t',
                href: `${route('internal.talent.index')}?cari=${encodeURIComponent(term)}`,
                group: 'all',
                title: `Semua talent untuk "${term}"`,
                detail: null,
            });
        }
        if (canCollaboration) {
            all.push({
                key: 'all-c',
                href: `${route('internal.collaboration.index')}?cari=${encodeURIComponent(term)}`,
                group: 'all',
                title: `Semua kerja sama untuk "${term}"`,
                detail: null,
            });
        }
        result.push({ title: 'Lihat di halaman daftar', icon: MagnifyingGlassIcon, options: all });

        return result;
    }, [data, term, canTalent, canCollaboration]);

    const options = groups.flatMap((g) => g.options);
    const hasHits = groups.some((g) => g.options.some((o) => o.group !== 'all'));

    const go = (option: Option) => {
        onDone();
        router.visit(option.href);
    };

    useEffect(() => {
        listRef.current?.querySelector(`[data-index="${active}"]`)?.scrollIntoView({ block: 'nearest' });
    }, [active]);

    const onKeyDown = (e: KeyboardEvent<HTMLInputElement>) => {
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            setActive((i) => Math.min(i + 1, options.length - 1));
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            setActive((i) => Math.max(i - 1, 0));
        } else if (e.key === 'Enter' && options[active]) {
            e.preventDefault();
            go(options[active]);
        }
    };

    let index = -1;

    return (
        <>
            <div className="border-outline-variant flex items-center gap-3 border-b px-4 py-3 pr-12">
                {loading ? (
                    <CircleNotchIcon className="text-on-surface-variant size-5 shrink-0 animate-spin" aria-hidden="true" />
                ) : (
                    <MagnifyingGlassIcon className="text-on-surface-variant size-5 shrink-0" aria-hidden="true" />
                )}
                <input
                    autoFocus
                    type="text"
                    inputMode="search"
                    enterKeyHint="search"
                    autoComplete="off"
                    value={query}
                    onChange={(e) => setQuery(e.target.value)}
                    onKeyDown={onKeyDown}
                    placeholder={`${label}: nama, username, email, telepon, atau nomor kerja sama`}
                    aria-label={label}
                    role="combobox"
                    aria-expanded={options.length > 0}
                    aria-controls={listId}
                    aria-autocomplete="list"
                    aria-activedescendant={options[active] ? `${listId}-${active}` : undefined}
                    className="text-body-lg text-on-surface placeholder:text-on-surface-variant min-w-0 flex-1 bg-transparent outline-none"
                />
            </div>

            <div ref={listRef} id={listId} role="listbox" aria-label="Hasil pencarian" className="min-h-0 flex-1 overflow-y-auto p-2">
                {term.length < MIN_LENGTH ? (
                    <p className="text-body-md text-on-surface-variant px-3 py-8 text-center">
                        Ketik minimal {MIN_LENGTH} huruf untuk mulai mencari.
                    </p>
                ) : error ? (
                    <p className="text-body-md text-error px-3 py-8 text-center" role="alert">
                        {error}
                    </p>
                ) : data && !hasHits && !loading ? (
                    <p className="text-body-md text-on-surface-variant px-3 pt-6 pb-2 text-center">Tidak ada talent atau kerja sama yang cocok.</p>
                ) : null}

                {groups.map((group) => (
                    <div key={group.title} role="group" aria-label={group.title} className="mb-1">
                        <p className="text-label-md text-on-surface-variant px-3 pt-3 pb-1.5">{group.title}</p>
                        {group.options.map((option) => {
                            index += 1;
                            const i = index;
                            const Icon = group.icon;

                            return (
                                <div
                                    key={option.key}
                                    id={`${listId}-${i}`}
                                    data-index={i}
                                    role="option"
                                    aria-selected={i === active}
                                    onMouseMove={() => setActive(i)}
                                    onClick={() => go(option)}
                                    className={cn(
                                        'pointer-coarse:min-h-11 flex cursor-pointer items-center gap-3 rounded-lg px-3 py-2.5',
                                        i === active && 'bg-surface-container',
                                    )}
                                >
                                    <Icon className="text-on-surface-variant size-4 shrink-0" aria-hidden="true" />
                                    <span className="min-w-0 flex-1">
                                        <span
                                            className={cn(
                                                'text-title-sm text-on-surface block truncate',
                                                option.group === 'collaboration' && 'font-mono',
                                            )}
                                        >
                                            {option.title}
                                        </span>
                                        {option.detail && (
                                            <span className="text-body-sm text-on-surface-variant block truncate">{option.detail}</span>
                                        )}
                                    </span>
                                    {option.status && (
                                        <Badge variant={option.status.badge} dot className="shrink-0">
                                            {option.status.label}
                                        </Badge>
                                    )}
                                </div>
                            );
                        })}
                    </div>
                ))}
            </div>
        </>
    );
}
