import InputError from '@/components/input-error';
import ActivityTimeline from '@/components/internal/activity-timeline';
import PageHeader from '@/components/page-header';
import Pagination from '@/components/pagination';
import SectionCard from '@/components/section-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import InternalLayout from '@/layouts/internal-layout';
import { formatDateTime, formatNumber, formatRelativeTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import { type ActivityEntry, type Paginated } from '@/types';
import { Head, router, useForm } from '@inertiajs/react';
import { ArrowCounterClockwiseIcon, CheckCircleIcon, CheckIcon, CircleNotchIcon, CopyIcon, FloppyDiskIcon, WarningIcon } from '@phosphor-icons/react';
import { type FormEvent, type ReactNode, useState } from 'react';

interface SettingField {
    key: string;
    label: string;
    description: string;
    unit: string;
    default: number;
    min: number;
    max: number;
    value: number;
}

interface QueueSummary {
    driver: string;
    /** Null jika driver antrean bukan database. */
    pending: number | null;
    oldestPendingMinutes: number | null;
    stale: boolean;
    failed: number;
    failedLastWeek: number;
}

interface FailedJob {
    uuid: string;
    name: string;
    class: string;
    queue: string;
    connection: string;
    error: string;
    exception: string | null;
    failed_at: string;
}

interface SystemInfo {
    environment: string;
    debug: boolean;
    timezone: string;
    mailer: string;
    php: string;
    laravel: string;
}

interface SystemErrorRow {
    id: number;
    reference: string;
    exception: string;
    name: string;
    message: string;
    location: string;
    method: string | null;
    url: string | null;
    occurrences: number;
    first_seen_at: string;
    last_seen_at: string;
    resolved_at: string | null;
    /** Hanya di detail. */
    user: string | null;
    resolver: string | null;
    trace: string | null;
}

interface Props {
    settings: SettingField[];
    canManageSettings: boolean;
    activities: ActivityEntry[];
    /** Null jika pengguna tidak memiliki `system.jobs.view`. */
    queue: QueueSummary | null;
    failedJobs: Paginated<FailedJob> | null;
    selectedJob: FailedJob | null;
    /** Error aplikasi yang belum ditangani (terbaru dulu). */
    errors: SystemErrorRow[] | null;
    resolvedErrors: number | null;
    selectedError: SystemErrorRow | null;
    system: SystemInfo | null;
    staleMinutes: number;
}

type SettingValues = Record<string, string>;

const toValues = (settings: SettingField[], pick: (s: SettingField) => number): SettingValues =>
    Object.fromEntries(settings.map((s) => [s.key, String(pick(s))]));

/**
 * Membuka/menutup detail lewat query (`job` atau `error`) agar tautannya bisa dibagikan,
 * termasuk dari notifikasi N-16/N-17.
 */
function visitDetail(key: 'job' | 'error', value: string | number | null) {
    const params = Object.fromEntries(new URLSearchParams(window.location.search));
    if (value !== null) {
        params[key] = String(value);
    } else {
        delete params[key];
    }
    router.get(window.location.pathname, params, {
        only: [key === 'job' ? 'selectedJob' : 'selectedError'],
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

const visitJob = (uuid: string | null) => visitDetail('job', uuid);

/**
 * Pengaturan → Sistem: ambang batas (FR-SET-03) serta antrean dan job gagal (FR-SET-04).
 */
export default function Sistem({
    settings,
    canManageSettings,
    activities,
    queue,
    failedJobs,
    selectedJob,
    errors,
    resolvedErrors,
    selectedError,
    system,
    staleMinutes,
}: Props) {
    const form = useForm<SettingValues>(toValues(settings, (s) => s.value));
    const saved = toValues(settings, (s) => s.value);
    const dirty = settings.some((s) => form.data[s.key] !== saved[s.key]);
    const atDefault = settings.every((s) => form.data[s.key] === String(s.default));

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.transform((data) => Object.fromEntries(Object.entries(data).map(([k, v]) => [k, v === '' ? '' : Number(v)])));
        form.put(route('internal.pengaturan.sistem.update'), {
            preserveScroll: true,
            onSuccess: () => form.setDefaults(),
        });
    };

    return (
        <InternalLayout breadcrumbs={[{ title: 'Pengaturan' }, { title: 'Sistem' }]}>
            <Head title="Sistem" />

            <PageHeader title="Sistem" description="Ambang batas yang dipakai pengingat dan penanda otomatis, serta kondisi antrean di server." />

            {system && system.debug && system.environment === 'production' && (
                <div role="alert" className="bg-error-container text-on-error-container text-body-md flex gap-3 rounded-xl px-4 py-3">
                    <WarningIcon className="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                    <p>
                        <strong>Mode debug aktif di production.</strong> Pesan error dapat menampilkan detail server ke pengguna. Minta developer
                        mengubah <code className="font-mono">APP_DEBUG=false</code>.
                    </p>
                </div>
            )}

            {errors && errors.length > 0 && <ErrorList errors={errors} resolved={resolvedErrors ?? 0} />}

            <SectionCard
                title="Ambang batas"
                description={
                    canManageSettings
                        ? 'Perubahan langsung berlaku untuk penanda di daftar dan pengingat terjadwal berikutnya.'
                        : 'Hanya pemilik hak "Kelola master data & ambang batas" yang dapat mengubah nilai ini.'
                }
            >
                <form onSubmit={submit} noValidate>
                    <div className="grid gap-5 md:grid-cols-3">
                        {settings.map((s) => {
                            const id = `setting-${s.key}`;
                            const changed = form.data[s.key] !== saved[s.key];
                            return (
                                <div key={s.key} className="flex flex-col gap-1.5">
                                    <Label htmlFor={id} className="text-label-md">
                                        {s.label}
                                    </Label>
                                    <div className="relative">
                                        <Input
                                            id={id}
                                            type="number"
                                            inputMode="numeric"
                                            min={s.min}
                                            max={s.max}
                                            step={1}
                                            value={form.data[s.key]}
                                            onChange={(e) => form.setData(s.key, e.target.value)}
                                            disabled={!canManageSettings}
                                            aria-invalid={form.errors[s.key] ? true : undefined}
                                            aria-describedby={`${id}-hint`}
                                            className={cn('tabular pr-14', changed && 'border-warning ring-warning/25 ring-1')}
                                        />
                                        <span className="text-body-md text-on-surface-variant pointer-events-none absolute inset-y-0 right-3 flex items-center">
                                            {s.unit}
                                        </span>
                                    </div>
                                    <p id={`${id}-hint`} className="text-body-sm text-on-surface-variant">
                                        {s.description}{' '}
                                        <span className="text-outline">
                                            Default {s.default} {s.unit}, rentang {s.min}–{s.max}.
                                        </span>
                                    </p>
                                    <InputError message={form.errors[s.key]} />
                                </div>
                            );
                        })}
                    </div>

                    {canManageSettings && (
                        <div className="border-outline-variant mt-6 flex flex-col-reverse gap-2 border-t pt-4 sm:flex-row sm:items-center sm:justify-between">
                            <Button
                                type="button"
                                variant="ghost"
                                disabled={atDefault || form.processing}
                                onClick={() => form.setData(toValues(settings, (s) => s.default))}
                            >
                                <ArrowCounterClockwiseIcon /> Isi nilai default
                            </Button>
                            <div className="flex flex-col-reverse gap-2 sm:flex-row">
                                {dirty && (
                                    <Button type="button" variant="outline" disabled={form.processing} onClick={() => form.setData(saved)}>
                                        Batal
                                    </Button>
                                )}
                                <Button type="submit" disabled={!dirty || form.processing}>
                                    {form.processing ? <CircleNotchIcon className="animate-spin" /> : <FloppyDiskIcon />} Simpan
                                </Button>
                            </div>
                        </div>
                    )}
                </form>
            </SectionCard>

            {queue && system && (
                <div className="grid items-start gap-6 lg:grid-cols-3">
                    <SectionCard
                        title="Antrean"
                        className="lg:col-span-2"
                        description="Email dan notifikasi dikirim lewat antrean oleh queue worker di server."
                    >
                        {queue.stale && (
                            <div
                                role="alert"
                                className="bg-warning-container text-on-warning-container text-body-md mb-4 flex gap-3 rounded-xl px-4 py-3"
                            >
                                <WarningIcon className="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                                <p>
                                    Ada job yang menunggu lebih dari {staleMinutes} menit. Kemungkinan queue worker tidak berjalan, sehingga email dan
                                    notifikasi tertunda. Hubungi developer.
                                </p>
                            </div>
                        )}
                        <div className="grid gap-3 sm:grid-cols-3">
                            <Tile
                                label="Menunggu diproses"
                                value={queue.pending === null ? '–' : formatNumber(queue.pending)}
                                hint={
                                    queue.pending === null
                                        ? `Driver ${queue.driver}: tidak dipantau`
                                        : queue.oldestPendingMinutes === null
                                          ? 'Tidak ada antrean'
                                          : `Terlama ${queue.oldestPendingMinutes} menit`
                                }
                                tone={queue.stale ? 'warning' : 'neutral'}
                            />
                            <Tile
                                label="Gagal 7 hari terakhir"
                                value={formatNumber(queue.failedLastWeek)}
                                tone={queue.failedLastWeek > 0 ? 'error' : 'neutral'}
                            />
                            <Tile label="Total job gagal" value={formatNumber(queue.failed)} hint="Disimpan 30 hari" />
                        </div>
                    </SectionCard>

                    <SectionCard title="Info server">
                        <dl className="text-body-md divide-outline-variant divide-y">
                            <InfoRow label="Lingkungan">{system.environment}</InfoRow>
                            <InfoRow label="Mode debug">
                                <Badge variant={system.debug ? (system.environment === 'production' ? 'error' : 'warning') : 'success'}>
                                    {system.debug ? 'Aktif' : 'Nonaktif'}
                                </Badge>
                            </InfoRow>
                            <InfoRow label="Zona waktu">{system.timezone}</InfoRow>
                            <InfoRow label="Pengiriman email">{system.mailer}</InfoRow>
                            <InfoRow label="Driver antrean">{queue.driver}</InfoRow>
                            <InfoRow label="Versi">
                                PHP {system.php} · Laravel {system.laravel}
                            </InfoRow>
                        </dl>
                    </SectionCard>
                </div>
            )}

            {failedJobs && (
                <SectionCard
                    title="Job gagal"
                    description="Job yang tetap gagal setelah dicoba ulang otomatis. Klik untuk melihat detail error dan teruskan ke developer."
                >
                    {failedJobs.data.length === 0 ? (
                        <div className="py-8 text-center">
                            <p className="text-title-md text-on-surface">Tidak ada job gagal</p>
                            <p className="text-body-md text-on-surface-variant mt-1">Semua email dan notifikasi terkirim tanpa error.</p>
                        </div>
                    ) : (
                        <div className="space-y-4">
                            <ul className="divide-outline-variant border-outline-variant divide-y overflow-hidden rounded-xl border">
                                {failedJobs.data.map((job) => (
                                    <li key={job.uuid}>
                                        <button
                                            type="button"
                                            onClick={() => visitJob(job.uuid)}
                                            className="hover:bg-surface-container-low/60 focus-visible:bg-surface-container-low flex w-full flex-col gap-1 px-4 py-3 text-left transition-colors duration-150 focus-visible:outline-none sm:flex-row sm:items-start sm:gap-4"
                                        >
                                            <span className="sm:w-44 sm:shrink-0">
                                                <span className="text-title-sm text-on-surface block">{job.name}</span>
                                                <span className="text-body-sm text-on-surface-variant block" title={formatDateTime(job.failed_at)}>
                                                    {formatRelativeTime(job.failed_at)} · antrean {job.queue}
                                                </span>
                                            </span>
                                            <span className="text-body-sm text-on-surface-variant line-clamp-2 min-w-0 font-mono break-all">
                                                {job.error || 'Tanpa pesan error'}
                                            </span>
                                        </button>
                                    </li>
                                ))}
                            </ul>
                            <Pagination meta={failedJobs} />
                        </div>
                    )}
                </SectionCard>
            )}

            {errors && errors.length === 0 && <ErrorList errors={errors} resolved={resolvedErrors ?? 0} />}

            <SectionCard title="Riwayat perubahan" description="Perubahan ambang batas, terbaru di atas.">
                <ActivityTimeline activities={activities} emptyText="Ambang batas belum pernah diubah. Semua nilai masih default." />
            </SectionCard>

            <FailedJobDialog job={selectedJob} />
            <ErrorDialog error={selectedError} />
        </InternalLayout>
    );
}

function Tile({ label, value, hint, tone = 'neutral' }: { label: string; value: string; hint?: string; tone?: 'neutral' | 'warning' | 'error' }) {
    return (
        <div
            className={cn(
                'rounded-xl px-4 py-3',
                tone === 'neutral' && 'bg-surface-container-low',
                tone === 'warning' && 'bg-warning-container text-on-warning-container',
                tone === 'error' && 'bg-error-container text-on-error-container',
            )}
        >
            <p className={cn('text-label-md', tone === 'neutral' && 'text-on-surface-variant')}>{label}</p>
            <p className={cn('font-heading tabular mt-1 text-[26px] leading-tight font-bold', tone === 'neutral' && 'text-on-surface')}>{value}</p>
            {hint && <p className={cn('text-body-sm', tone === 'neutral' && 'text-on-surface-variant')}>{hint}</p>}
        </div>
    );
}

function InfoRow({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="flex items-center justify-between gap-3 py-2.5 first:pt-0 last:pb-0">
            <dt className="text-on-surface-variant">{label}</dt>
            <dd className="text-on-surface text-right">{children}</dd>
        </div>
    );
}

function FailedJobDialog({ job }: { job: FailedJob | null }) {
    const [copied, setCopied] = useState(false);

    const copy = async () => {
        if (!job) return;
        const text = [
            `Job: ${job.class}`,
            `UUID: ${job.uuid}`,
            `Antrean: ${job.connection}/${job.queue}`,
            `Gagal: ${job.failed_at}`,
            '',
            job.exception ?? job.error,
        ].join('\n');
        try {
            await navigator.clipboard.writeText(text);
            setCopied(true);
            setTimeout(() => setCopied(false), 2000);
        } catch {
            setCopied(false);
        }
    };

    return (
        <Dialog open={job !== null} onOpenChange={(open) => !open && visitJob(null)}>
            <DialogContent className="sm:max-w-3xl">
                {job && (
                    <>
                        <DialogHeader>
                            <DialogTitle>{job.name}</DialogTitle>
                            <DialogDescription className="font-mono break-all">{job.class}</DialogDescription>
                        </DialogHeader>
                        <dl className="text-body-sm grid grid-cols-2 gap-x-4 gap-y-2 sm:grid-cols-3">
                            <div>
                                <dt className="text-on-surface-variant">Waktu gagal</dt>
                                <dd className="text-on-surface">{formatDateTime(job.failed_at)}</dd>
                            </div>
                            <div>
                                <dt className="text-on-surface-variant">Antrean</dt>
                                <dd className="text-on-surface">
                                    {job.connection} / {job.queue}
                                </dd>
                            </div>
                            <div className="col-span-2 sm:col-span-1">
                                <dt className="text-on-surface-variant">UUID</dt>
                                <dd className="text-on-surface font-mono break-all">{job.uuid}</dd>
                            </div>
                        </dl>
                        <pre className="bg-surface-container-low text-on-surface max-h-[50svh] overflow-auto rounded-xl p-4 font-mono text-xs leading-relaxed break-words whitespace-pre-wrap">
                            {job.exception ?? job.error}
                        </pre>
                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={copy}>
                                {copied ? <CheckIcon /> : <CopyIcon />} {copied ? 'Tersalin' : 'Salin detail'}
                            </Button>
                            <Button type="button" onClick={() => visitJob(null)}>
                                Tutup
                            </Button>
                        </DialogFooter>
                    </>
                )}
            </DialogContent>
        </Dialog>
    );
}

/** Error aplikasi yang belum ditangani; dikelompokkan per sumber, dengan jumlah kejadian. */
function ErrorList({ errors, resolved }: { errors: SystemErrorRow[]; resolved: number }) {
    return (
        <SectionCard
            title="Error aplikasi"
            description={
                errors.length > 0
                    ? `${errors.length} error belum ditangani. Teruskan detailnya ke developer, lalu tandai selesai setelah diperbaiki.`
                    : 'Error di server tercatat otomatis di sini, dan pemantau sistem diberi tahu lewat lonceng.'
            }
        >
            {errors.length === 0 ? (
                <div className="bg-success-container text-on-success-container flex items-center gap-3 rounded-xl p-4">
                    <CheckCircleIcon weight="fill" className="size-5 shrink-0" aria-hidden="true" />
                    <p className="text-body-md">
                        Tidak ada error yang belum ditangani.{resolved > 0 && ` ${formatNumber(resolved)} error lama sudah ditandai selesai.`}
                    </p>
                </div>
            ) : (
                <ul className="divide-outline-variant border-outline-variant divide-y overflow-hidden rounded-xl border">
                    {errors.map((error) => (
                        <li key={error.id}>
                            <button
                                type="button"
                                onClick={() => visitDetail('error', error.id)}
                                className="hover:bg-surface-container-low/60 focus-visible:bg-surface-container-low flex w-full flex-col gap-1 px-4 py-3 text-left transition-colors duration-150 focus-visible:outline-none sm:flex-row sm:items-start sm:gap-4"
                            >
                                <span className="sm:w-48 sm:shrink-0">
                                    <span className="text-title-sm text-on-surface block">{error.name}</span>
                                    <span className="text-body-sm text-on-surface-variant block font-mono">{error.reference}</span>
                                </span>
                                <span className="min-w-0 flex-1">
                                    <span className="text-body-md text-on-surface line-clamp-2 break-words">{error.message}</span>
                                    <span className="text-body-sm text-on-surface-variant mt-0.5 block" title={formatDateTime(error.last_seen_at)}>
                                        Terakhir {formatRelativeTime(error.last_seen_at)}
                                        {error.url && <> · {error.url}</>}
                                    </span>
                                </span>
                                <Badge variant={error.occurrences > 1 ? 'error' : 'neutral'} className="tabular self-start">
                                    {formatNumber(error.occurrences)}× terjadi
                                </Badge>
                            </button>
                        </li>
                    ))}
                </ul>
            )}
        </SectionCard>
    );
}

function ErrorDialog({ error }: { error: SystemErrorRow | null }) {
    const [copied, setCopied] = useState(false);
    const [processing, setProcessing] = useState(false);

    const copy = async () => {
        if (!error) return;
        const text = [
            `${error.reference} · ${error.exception}`,
            `Pesan: ${error.message}`,
            `Lokasi: ${error.location}`,
            error.url && `Alamat: ${error.method ?? ''} ${error.url}`.trim(),
            `Kejadian: ${error.occurrences}× (pertama ${error.first_seen_at}, terakhir ${error.last_seen_at})`,
            '',
            error.trace ?? '',
        ]
            .filter((line): line is string => typeof line === 'string')
            .join('\n');
        try {
            await navigator.clipboard.writeText(text);
            setCopied(true);
            setTimeout(() => setCopied(false), 2000);
        } catch {
            setCopied(false);
        }
    };

    const resolve = () => {
        if (!error) return;
        router.patch(
            route('internal.pengaturan.sistem.error.selesai', error.id),
            {},
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
            },
        );
    };

    return (
        <Dialog open={error !== null} onOpenChange={(open) => !open && visitDetail('error', null)}>
            <DialogContent className="sm:max-w-3xl">
                {error && (
                    <>
                        <DialogHeader>
                            <DialogTitle>{error.name}</DialogTitle>
                            <DialogDescription className="font-mono break-all">
                                {error.reference} · {error.exception}
                            </DialogDescription>
                        </DialogHeader>
                        <p className="text-body-md text-on-surface break-words">{error.message}</p>
                        <dl className="text-body-sm grid grid-cols-2 gap-x-4 gap-y-2 sm:grid-cols-3">
                            <div>
                                <dt className="text-on-surface-variant">Kejadian</dt>
                                <dd className="text-on-surface tabular">{formatNumber(error.occurrences)}×</dd>
                            </div>
                            <div>
                                <dt className="text-on-surface-variant">Pertama</dt>
                                <dd className="text-on-surface">{formatDateTime(error.first_seen_at)}</dd>
                            </div>
                            <div>
                                <dt className="text-on-surface-variant">Terakhir</dt>
                                <dd className="text-on-surface">{formatDateTime(error.last_seen_at)}</dd>
                            </div>
                            <div className="col-span-2 sm:col-span-3">
                                <dt className="text-on-surface-variant">Lokasi kode</dt>
                                <dd className="text-on-surface font-mono break-all">{error.location}</dd>
                            </div>
                            {error.url && (
                                <div className="col-span-2 sm:col-span-3">
                                    <dt className="text-on-surface-variant">Alamat</dt>
                                    <dd className="text-on-surface font-mono break-all">
                                        {error.method} {error.url}
                                        {error.user && <span className="text-on-surface-variant font-sans"> · oleh {error.user}</span>}
                                    </dd>
                                </div>
                            )}
                        </dl>
                        {error.trace && (
                            <pre className="bg-surface-container-low text-on-surface max-h-[40svh] overflow-auto rounded-xl p-4 font-mono text-xs leading-relaxed break-words whitespace-pre-wrap">
                                {error.trace}
                            </pre>
                        )}
                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={copy}>
                                {copied ? <CheckIcon /> : <CopyIcon />} {copied ? 'Tersalin' : 'Salin detail'}
                            </Button>
                            {error.resolved_at ? (
                                <p className="text-body-sm text-on-surface-variant self-center">
                                    Ditandai selesai {formatDateTime(error.resolved_at)}
                                    {error.resolver && ` oleh ${error.resolver}`}
                                </p>
                            ) : (
                                <Button type="button" onClick={resolve} disabled={processing}>
                                    {processing ? <CircleNotchIcon className="animate-spin" /> : <CheckIcon />} Tandai selesai
                                </Button>
                            )}
                        </DialogFooter>
                    </>
                )}
            </DialogContent>
        </Dialog>
    );
}
