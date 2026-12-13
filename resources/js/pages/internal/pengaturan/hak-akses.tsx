import ActivityTimeline from '@/components/internal/activity-timeline';
import PageHeader from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import InternalLayout from '@/layouts/internal-layout';
import { cn } from '@/lib/utils';
import { type ActivityEntry } from '@/types';
import { Head, router, usePage } from '@inertiajs/react';
import { ArrowCounterClockwiseIcon, CircleNotchIcon, DotsThreeIcon, FloppyDiskIcon, InfoIcon, LockIcon } from '@phosphor-icons/react';
import { useEffect, useMemo, useState } from 'react';

interface RoleColumn {
    value: string;
    label: string;
    users: number;
}

interface PermissionRow {
    name: string;
    label: string;
    description: string;
    note: string | null;
    /** Role => alasan sel tidak dapat diubah. */
    locks: Record<string, string>;
}

interface PermissionGroup {
    label: string;
    permissions: PermissionRow[];
}

type Matrix = Record<string, string[]>;

interface Props {
    roles: RoleColumn[];
    groups: PermissionGroup[];
    matrix: Matrix;
    defaults: Matrix;
    requires: Record<string, string[]>;
    conflicts: [string, string][];
    activities: ActivityEntry[];
}

/** Permission beserta semua yang wajib ikut (berulang). */
function withRequirements(permissions: string[], requires: Record<string, string[]>): string[] {
    const result = new Set(permissions);
    let size = -1;
    while (size !== result.size) {
        size = result.size;
        for (const p of [...result]) {
            for (const r of requires[p] ?? []) result.add(r);
        }
    }
    return [...result];
}

/** Permission yang (langsung atau tidak) membutuhkan `permission`. */
function dependentsOf(permission: string, requires: Record<string, string[]>): string[] {
    const result = new Set<string>();
    const queue = [permission];
    while (queue.length > 0) {
        const current = queue.pop()!;
        for (const [p, reqs] of Object.entries(requires)) {
            if (reqs.includes(current) && !result.has(p)) {
                result.add(p);
                queue.push(p);
            }
        }
    }
    return [...result];
}

/**
 * Pengaturan → Hak akses (Superadmin): matriks hak akses per role.
 * Aturan pengaman diperiksa ulang di server (UpdateRolePermissions).
 */
export default function HakAkses({ roles, groups, matrix, defaults, requires, conflicts, activities }: Props) {
    const { errors } = usePage().props as { errors: Record<string, string> };
    const [draft, setDraft] = useState<Matrix>(matrix);
    const [confirmOpen, setConfirmOpen] = useState(false);
    const [resetRole, setResetRole] = useState<RoleColumn | null>(null);
    const [processing, setProcessing] = useState(false);

    // Setelah simpan/reset, server mengirim matriks terbaru.
    useEffect(() => setDraft(matrix), [matrix]);

    const labels = useMemo(() => Object.fromEntries(groups.flatMap((g) => g.permissions.map((p) => [p.name, p.label]))), [groups]);
    const order = useMemo(() => groups.flatMap((g) => g.permissions.map((p) => p.name)), [groups]);
    const locks = useMemo(() => Object.fromEntries(groups.flatMap((g) => g.permissions.map((p) => [p.name, p.locks]))), [groups]);

    const has = (m: Matrix, role: string, permission: string) => m[role]?.includes(permission) ?? false;

    /** Alasan sel tidak dapat dicentang karena berpasangan dengan hak lain (BRL-09). */
    const conflictReason = (role: string, permission: string): string | null => {
        for (const [a, b] of conflicts) {
            const other = permission === a ? b : permission === b ? a : null;
            if (other && has(draft, role, other)) {
                return `Tidak bisa bersamaan dengan "${labels[other]}" (pengaju ≠ pembayar, BRL-09).`;
            }
        }
        return null;
    };

    /** Alasan hak tidak dapat dicabut karena dibutuhkan hak lain yang terkunci. */
    const requiredByLockedReason = (role: string, permission: string): string | null => {
        const locked = dependentsOf(permission, requires).filter((p) => locks[p]?.[role] && has(draft, role, p));
        return locked.length > 0 ? `Dibutuhkan oleh "${labels[locked[0]]}".` : null;
    };

    const toggle = (role: string, permission: string, checked: boolean) => {
        setDraft((current) => {
            const list = current[role] ?? [];
            let next: string[];
            if (checked) {
                // Hak yang wajib ikut dicentang otomatis, kecuali yang terkunci untuk role ini.
                next = withRequirements([...list, permission], requires).filter((p) => list.includes(p) || !locks[p]?.[role] || p === permission);
            } else {
                const remove = new Set([permission, ...dependentsOf(permission, requires).filter((p) => !locks[p]?.[role])]);
                next = list.filter((p) => !remove.has(p));
            }
            return { ...current, [role]: order.filter((p) => next.includes(p)) };
        });
    };

    const changes = useMemo(
        () =>
            roles
                .map((role) => ({
                    role,
                    added: order.filter((p) => has(draft, role.value, p) && !has(matrix, role.value, p)),
                    removed: order.filter((p) => !has(draft, role.value, p) && has(matrix, role.value, p)),
                }))
                .filter((c) => c.added.length > 0 || c.removed.length > 0),
        [draft, matrix, roles, order],
    );
    const changeCount = changes.reduce((sum, c) => sum + c.added.length + c.removed.length, 0);

    const save = () => {
        router.put(
            route('internal.pengaturan.hak-akses.update'),
            { matrix: draft },
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => {
                    setProcessing(false);
                    setConfirmOpen(false);
                },
            },
        );
    };

    const reset = () => {
        if (!resetRole) return;
        router.post(
            route('internal.pengaturan.hak-akses.reset', resetRole.value),
            {},
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => {
                    setProcessing(false);
                    setResetRole(null);
                },
            },
        );
    };

    const errorMessages = Object.entries(errors)
        .filter(([key]) => key.startsWith('matrix'))
        .map(([, message]) => message);

    return (
        <InternalLayout breadcrumbs={[{ title: 'Pengaturan' }, { title: 'Hak akses' }]}>
            <Head title="Hak akses" />

            <PageHeader
                title="Hak akses role"
                description="Atur apa saja yang boleh dilihat dan dilakukan tiap role. Menu, halaman, dan tombol ikut menyesuaikan pada klik berikutnya."
            />

            <div className="bg-primary-soft text-on-primary-soft text-body-md flex gap-3 rounded-xl px-4 py-3">
                <InfoIcon className="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                <div className="space-y-1">
                    <p>
                        Hak yang wajib ikut dicentang otomatis (mis. <em>Kelola</em> membutuhkan <em>Lihat</em>). Hak bergembok tidak dapat diubah
                        demi keamanan.
                    </p>
                    <p>
                        Yang masih ditentukan role, bukan hak akses: isi dashboard, notifikasi pengajuan baru (ke semua Finance), Finance hanya
                        melihat kerja sama yang memiliki pengajuan, dan akses portal talent.
                    </p>
                </div>
            </div>

            {errorMessages.length > 0 && (
                <div role="alert" className="bg-error-container text-on-error-container text-body-md rounded-xl px-4 py-3">
                    <p className="text-title-sm">Hak akses tidak disimpan</p>
                    <ul className="mt-1 list-disc pl-5">
                        {errorMessages.map((message) => (
                            <li key={message}>{message}</li>
                        ))}
                    </ul>
                </div>
            )}

            <section className="panel isolate overflow-hidden">
                <div className="max-h-[calc(100svh-14rem)] min-h-96 overflow-auto">
                    <table className="w-full border-separate border-spacing-0">
                        <caption className="sr-only">Matriks hak akses per role</caption>
                        <thead>
                            <tr>
                                <th
                                    scope="col"
                                    className="bg-surface-container-low border-outline-variant text-label-lg text-on-surface-variant sticky top-0 left-0 z-30 min-w-44 border-b px-4 py-3 text-left sm:min-w-64"
                                >
                                    Hak akses
                                </th>
                                {roles.map((role) => (
                                    <th
                                        key={role.value}
                                        scope="col"
                                        className="bg-surface-container-low border-outline-variant sticky top-0 z-20 min-w-32 border-b px-2 py-2 text-center"
                                    >
                                        <div className="flex items-center justify-center gap-0.5">
                                            <span className="text-title-sm text-on-surface">{role.label}</span>
                                            <DropdownMenu>
                                                <DropdownMenuTrigger asChild>
                                                    <Button variant="ghost" size="icon" className="size-7" aria-label={`Opsi ${role.label}`}>
                                                        <DotsThreeIcon />
                                                    </Button>
                                                </DropdownMenuTrigger>
                                                <DropdownMenuContent align="end">
                                                    <DropdownMenuItem onSelect={() => setResetRole(role)}>
                                                        <ArrowCounterClockwiseIcon />
                                                        Kembalikan ke default
                                                    </DropdownMenuItem>
                                                </DropdownMenuContent>
                                            </DropdownMenu>
                                        </div>
                                        <p className="text-body-sm text-on-surface-variant font-normal">{role.users} pengguna</p>
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        {groups.map((group) => (
                            <tbody key={group.label}>
                                <tr>
                                    <th
                                        scope="colgroup"
                                        colSpan={roles.length + 1}
                                        className="bg-surface-container text-label-md text-on-surface-variant border-outline-variant sticky left-0 border-b px-4 py-2 text-left"
                                    >
                                        {group.label}
                                    </th>
                                </tr>
                                {group.permissions.map((permission) => (
                                    <tr key={permission.name} className="group/row">
                                        <th
                                            scope="row"
                                            className="bg-surface-container-lowest group-hover/row:bg-surface-container-low border-outline-variant sticky left-0 z-10 border-b px-4 py-2.5 text-left font-normal"
                                        >
                                            <p className="text-title-sm text-on-surface">{permission.label}</p>
                                            <p className="text-body-sm text-on-surface-variant max-w-md">{permission.description}</p>
                                            {permission.note && <p className="text-body-sm text-on-warning-container mt-0.5">{permission.note}</p>}
                                        </th>
                                        {roles.map((role) => {
                                            const checked = has(draft, role.value, permission.name);
                                            const changed = checked !== has(matrix, role.value, permission.name);
                                            const lock =
                                                permission.locks[role.value] ??
                                                (checked
                                                    ? requiredByLockedReason(role.value, permission.name)
                                                    : conflictReason(role.value, permission.name));
                                            const id = `p-${role.value}-${permission.name}`;

                                            return (
                                                <td
                                                    key={role.value}
                                                    className={cn(
                                                        'border-outline-variant group-hover/row:bg-surface-container-low border-b px-2 py-2.5 text-center',
                                                        changed && 'bg-warning-container group-hover/row:bg-warning-container',
                                                    )}
                                                >
                                                    <div className="flex items-center justify-center gap-1.5" title={lock ?? undefined}>
                                                        <Checkbox
                                                            id={id}
                                                            checked={checked}
                                                            disabled={Boolean(lock) || processing}
                                                            onCheckedChange={(value) => toggle(role.value, permission.name, value === true)}
                                                            aria-label={`${permission.label} untuk ${role.label}${lock ? `. ${lock}` : ''}`}
                                                        />
                                                        {lock && <LockIcon className="text-on-surface-variant size-3.5" aria-hidden="true" />}
                                                    </div>
                                                </td>
                                            );
                                        })}
                                    </tr>
                                ))}
                            </tbody>
                        ))}
                    </table>
                </div>
            </section>

            {changeCount > 0 && (
                <div
                    role="region"
                    aria-label="Perubahan hak akses"
                    className="bg-inverse-surface text-inverse-on-surface sticky bottom-4 z-10 mx-auto flex w-full max-w-xl items-center gap-3 rounded-2xl px-4 py-3 shadow-lg"
                >
                    <p className="text-title-sm flex-1" aria-live="polite">
                        {changeCount} perubahan belum disimpan
                    </p>
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        className="text-inverse-on-surface hover:text-inverse-on-surface hover:bg-inverse-on-surface/10"
                        onClick={() => setDraft(matrix)}
                        disabled={processing}
                    >
                        Batal
                    </Button>
                    <Button type="button" size="sm" onClick={() => setConfirmOpen(true)} disabled={processing}>
                        <FloppyDiskIcon />
                        Simpan
                    </Button>
                </div>
            )}

            <section className="panel p-5">
                <h2 className="font-heading text-title-lg text-on-surface">Riwayat perubahan</h2>
                <p className="text-body-md text-on-surface-variant mb-4">
                    {activities.length > 0 ? `${activities.length} perubahan terakhir.` : null}
                </p>
                <ActivityTimeline activities={activities} emptyText="Belum ada perubahan hak akses." />
            </section>

            <Dialog open={confirmOpen} onOpenChange={(open) => !processing && setConfirmOpen(open)}>
                <DialogContent className="sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle className="font-heading text-headline-sm">Simpan hak akses?</DialogTitle>
                        <DialogDescription className="text-body-md text-on-surface-variant">
                            Perubahan berlaku untuk semua pengguna di role tersebut pada klik berikutnya.
                        </DialogDescription>
                    </DialogHeader>
                    <div className="max-h-80 space-y-3 overflow-y-auto">
                        {changes.map(({ role, added, removed }) => (
                            <div key={role.value} className="border-outline-variant rounded-xl border p-3">
                                <p className="text-title-sm text-on-surface">
                                    {role.label} <span className="text-body-sm text-on-surface-variant font-normal">· {role.users} pengguna</span>
                                </p>
                                <ul className="text-body-md mt-1 space-y-0.5">
                                    {added.map((p) => (
                                        <li key={p} className="text-on-success-container">
                                            + {labels[p]}
                                        </li>
                                    ))}
                                    {removed.map((p) => (
                                        <li key={p} className="text-error">
                                            − {labels[p]}
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        ))}
                    </div>
                    <DialogFooter className="gap-2">
                        <Button variant="outline" onClick={() => setConfirmOpen(false)} disabled={processing}>
                            Batal
                        </Button>
                        <Button onClick={save} disabled={processing}>
                            {processing && <CircleNotchIcon className="animate-spin" />}
                            Simpan
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            <Dialog open={resetRole !== null} onOpenChange={(open) => !open && !processing && setResetRole(null)}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle className="font-heading text-headline-sm">Kembalikan {resetRole?.label} ke default?</DialogTitle>
                        <DialogDescription className="text-body-md text-on-surface-variant">
                            Hak akses {resetRole?.label} disamakan dengan pengaturan awal sistem. Semua perubahan yang belum disimpan di halaman ini
                            ikut dibuang.
                        </DialogDescription>
                    </DialogHeader>
                    {resetRole && (
                        <ResetPreview
                            current={matrix[resetRole.value] ?? []}
                            target={defaults[resetRole.value] ?? []}
                            order={order}
                            labels={labels}
                        />
                    )}
                    <DialogFooter className="gap-2">
                        <Button variant="outline" onClick={() => setResetRole(null)} disabled={processing}>
                            Batal
                        </Button>
                        <Button onClick={reset} disabled={processing}>
                            {processing && <CircleNotchIcon className="animate-spin" />}
                            Kembalikan
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </InternalLayout>
    );
}

function ResetPreview({ current, target, order, labels }: { current: string[]; target: string[]; order: string[]; labels: Record<string, string> }) {
    const added = order.filter((p) => target.includes(p) && !current.includes(p));
    const removed = order.filter((p) => !target.includes(p) && current.includes(p));

    if (added.length === 0 && removed.length === 0) {
        return <p className="text-body-md text-on-surface-variant">Hak akses yang tersimpan sudah sama dengan default.</p>;
    }

    return (
        <ul className="border-outline-variant text-body-md max-h-64 space-y-0.5 overflow-y-auto rounded-xl border p-3">
            {added.map((p) => (
                <li key={p} className="text-on-success-container">
                    + {labels[p]}
                </li>
            ))}
            {removed.map((p) => (
                <li key={p} className="text-error">
                    − {labels[p]}
                </li>
            ))}
        </ul>
    );
}
