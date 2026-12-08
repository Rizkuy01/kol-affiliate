import ConfirmDialog from '@/components/confirm-dialog';
import InitialsAvatar from '@/components/initials-avatar';
import PageHeader from '@/components/page-header';
import Pagination from '@/components/pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import InternalLayout from '@/layouts/internal-layout';
import { formatDateTime } from '@/lib/format';
import { type Option, type Paginated } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { Ellipsis, Mail, Pencil, Plus, Power, Search } from 'lucide-react';
import { FormEventHandler, useState } from 'react';

export interface InternalUser {
    ulid: string;
    name: string;
    email: string;
    role: string | null;
    role_label: string | null;
    is_active: boolean;
    last_login_at: string | null;
    created_at: string | null;
    is_self: boolean;
}

interface Filters {
    cari: string;
    role: string;
    status: string;
}

interface Props {
    users: Paginated<InternalUser>;
    filters: Filters;
    roles: Option[];
}

type PendingAction = { type: 'status' | 'link'; user: InternalUser } | null;

export default function PenggunaIndex({ users, filters, roles }: Props) {
    const [form, setForm] = useState<Filters>(filters);
    const [pending, setPending] = useState<PendingAction>(null);
    const [processing, setProcessing] = useState(false);

    const applyFilters = (next: Filters) => {
        const query = Object.fromEntries(Object.entries(next).filter(([, value]) => value !== ''));
        router.get(route('internal.pengaturan.pengguna.index'), query, { preserveState: true, preserveScroll: true, replace: true });
    };

    const submitSearch: FormEventHandler = (e) => {
        e.preventDefault();
        applyFilters(form);
    };

    const changeFilter = (key: keyof Filters, value: string) => {
        const next = { ...form, [key]: value };
        setForm(next);
        applyFilters(next);
    };

    const runPending = () => {
        if (!pending) return;
        const options = {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => {
                setProcessing(false);
                setPending(null);
            },
        };

        if (pending.type === 'status') {
            router.patch(route('internal.pengaturan.pengguna.status', pending.user.ulid), {}, options);
        } else {
            router.post(route('internal.pengaturan.pengguna.tautan-password', pending.user.ulid), {}, options);
        }
    };

    const hasFilters = filters.cari !== '' || filters.role !== '' || filters.status !== '';

    return (
        <InternalLayout breadcrumbs={[{ title: 'Pengaturan' }, { title: 'Pengguna' }]}>
            <Head title="Pengguna" />

            <PageHeader
                title="Pengguna internal"
                description="Kelola akun Superadmin, Admin, Finance, dan Management. Akun talent dikelola melalui undangan di modul Talent."
                actions={
                    <Button asChild>
                        <Link href={route('internal.pengaturan.pengguna.create')}>
                            <Plus />
                            Tambah Pengguna
                        </Link>
                    </Button>
                }
            />

            <section className="panel">
                <form onSubmit={submitSearch} className="border-outline-variant grid gap-3 border-b p-4 md:grid-cols-[1fr_200px_200px]">
                    <div>
                        <Label htmlFor="cari" className="sr-only">
                            Cari pengguna
                        </Label>
                        <div className="relative">
                            <Search className="text-on-surface-variant absolute top-1/2 left-3 size-4 -translate-y-1/2" aria-hidden="true" />
                            <Input
                                id="cari"
                                type="search"
                                placeholder="Cari nama atau email, lalu tekan Enter"
                                className="pl-9"
                                value={form.cari}
                                onChange={(e) => setForm({ ...form, cari: e.target.value })}
                            />
                        </div>
                    </div>
                    <div>
                        <Label htmlFor="role" className="sr-only">
                            Role
                        </Label>
                        <NativeSelect id="role" value={form.role} onChange={(e) => changeFilter('role', e.target.value)}>
                            <option value="">Semua role</option>
                            {roles.map((role) => (
                                <option key={role.value} value={role.value}>
                                    {role.label}
                                </option>
                            ))}
                        </NativeSelect>
                    </div>
                    <div>
                        <Label htmlFor="status" className="sr-only">
                            Status
                        </Label>
                        <NativeSelect id="status" value={form.status} onChange={(e) => changeFilter('status', e.target.value)}>
                            <option value="">Semua status</option>
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </NativeSelect>
                    </div>
                </form>

                {users.data.length === 0 ? (
                    <div className="px-6 py-12 text-center">
                        <p className="text-title-md text-on-surface">{hasFilters ? 'Tidak ada pengguna yang cocok' : 'Belum ada pengguna'}</p>
                        <p className="text-body-md text-on-surface-variant mt-1">
                            {hasFilters ? 'Ubah kata kunci atau filter pencarian.' : 'Tambahkan pengguna internal pertama.'}
                        </p>
                    </div>
                ) : (
                    <>
                        {/* Desktop: tabel */}
                        <div className="hidden overflow-x-auto md:block">
                            <table className="w-full text-left">
                                <thead className="bg-surface-container-low/60 border-outline-variant border-y">
                                    <tr className="text-label-sm text-outline tracking-wider uppercase">
                                        <th scope="col" className="px-5 py-3.5">
                                            Nama
                                        </th>
                                        <th scope="col" className="px-5 py-3.5">
                                            Role
                                        </th>
                                        <th scope="col" className="px-5 py-3.5">
                                            Status
                                        </th>
                                        <th scope="col" className="px-5 py-3.5">
                                            Login terakhir
                                        </th>
                                        <th scope="col" className="px-5 py-3.5">
                                            <span className="sr-only">Aksi</span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-outline-variant/60 divide-y">
                                    {users.data.map((user) => (
                                        <tr key={user.ulid} className="text-body-md hover:bg-surface-container-low/60 transition-colors duration-150">
                                            <td className="px-5 py-3.5">
                                                <div className="flex items-center gap-3">
                                                    <InitialsAvatar name={user.name} />
                                                    <div className="min-w-0">
                                                        <p className="text-title-sm text-on-surface">
                                                            {user.name}
                                                            {user.is_self && <span className="text-on-surface-variant font-normal"> (Anda)</span>}
                                                        </p>
                                                        <p className="text-body-sm text-on-surface-variant">{user.email}</p>
                                                    </div>
                                                </div>
                                            </td>
                                            <td className="px-5 py-3.5">
                                                <Badge variant="secondary">{user.role_label ?? '—'}</Badge>
                                            </td>
                                            <td className="px-5 py-3.5">
                                                <StatusBadge active={user.is_active} />
                                            </td>
                                            <td className="text-on-surface-variant tabular px-5 py-3.5">{formatDateTime(user.last_login_at)}</td>
                                            <td className="px-5 py-3.5 text-right">
                                                <UserActions user={user} onAction={setPending} />
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        {/* Mobile: kartu (SRS §6.3 butir 3) */}
                        <ul className="divide-outline-variant/60 divide-y md:hidden">
                            {users.data.map((user) => (
                                <li key={user.ulid} className="flex items-start gap-3 p-4">
                                    <div className="min-w-0 flex-1">
                                        <p className="text-title-sm text-on-surface truncate">
                                            {user.name}
                                            {user.is_self && <span className="text-on-surface-variant font-normal"> (Anda)</span>}
                                        </p>
                                        <p className="text-body-sm text-on-surface-variant truncate">{user.email}</p>
                                        <div className="mt-2 flex flex-wrap gap-1.5">
                                            <Badge variant="secondary">{user.role_label ?? '—'}</Badge>
                                            <StatusBadge active={user.is_active} />
                                        </div>
                                        <p className="text-body-sm text-on-surface-variant tabular mt-2">
                                            Login terakhir: {formatDateTime(user.last_login_at)}
                                        </p>
                                    </div>
                                    <UserActions user={user} onAction={setPending} />
                                </li>
                            ))}
                        </ul>
                    </>
                )}

                <div className="border-outline-variant border-t px-5 py-3.5">
                    <Pagination meta={users} />
                </div>
            </section>

            <ConfirmDialog
                open={pending !== null}
                onOpenChange={(open) => !open && !processing && setPending(null)}
                processing={processing}
                destructive={pending?.type === 'status' && pending.user.is_active}
                title={
                    pending?.type === 'link'
                        ? 'Kirim tautan atur password?'
                        : pending?.user.is_active
                          ? 'Nonaktifkan akun?'
                          : 'Aktifkan kembali akun?'
                }
                description={
                    pending?.type === 'link' ? (
                        <>
                            Tautan untuk mengatur password akan dikirim ke <strong>{pending.user.email}</strong>.
                        </>
                    ) : pending?.user.is_active ? (
                        <>
                            <strong>{pending.user.name}</strong> tidak akan dapat login. Riwayat aktivitasnya tetap tersimpan.
                        </>
                    ) : (
                        <>
                            <strong>{pending?.user.name}</strong> akan dapat login kembali.
                        </>
                    )
                }
                confirmLabel={pending?.type === 'link' ? 'Kirim tautan' : pending?.user.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                onConfirm={runPending}
            />
        </InternalLayout>
    );
}

function StatusBadge({ active }: { active: boolean }) {
    return active ? (
        <Badge variant="success" dot>
            Aktif
        </Badge>
    ) : (
        <Badge variant="neutral" dot>
            Nonaktif
        </Badge>
    );
}

function UserActions({ user, onAction }: { user: InternalUser; onAction: (action: PendingAction) => void }) {
    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button variant="ghost" size="icon-sm" aria-label={`Aksi untuk ${user.name}`}>
                    <Ellipsis />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-56">
                <DropdownMenuItem asChild>
                    <Link href={route('internal.pengaturan.pengguna.edit', user.ulid)} className="cursor-pointer">
                        <Pencil className="mr-2 size-4" />
                        Ubah
                    </Link>
                </DropdownMenuItem>
                {user.is_active && (
                    <DropdownMenuItem className="cursor-pointer" onSelect={() => onAction({ type: 'link', user })}>
                        <Mail className="mr-2 size-4" />
                        Kirim tautan password
                    </DropdownMenuItem>
                )}
                {!user.is_self && (
                    <DropdownMenuItem
                        className={user.is_active ? 'text-error focus:text-error cursor-pointer' : 'cursor-pointer'}
                        onSelect={() => onAction({ type: 'status', user })}
                    >
                        <Power className="mr-2 size-4" />
                        {user.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                    </DropdownMenuItem>
                )}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
