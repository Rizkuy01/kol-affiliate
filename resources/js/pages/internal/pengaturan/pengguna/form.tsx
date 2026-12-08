import InputError from '@/components/input-error';
import ActivityTimeline from '@/components/internal/activity-timeline';
import PageHeader from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import InternalLayout from '@/layouts/internal-layout';
import { type ActivityEntry, type Option } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import { Info, LoaderCircle } from 'lucide-react';
import { FormEventHandler } from 'react';
import { type InternalUser } from './index';

interface Props {
    user: InternalUser | null;
    roles: Option[];
    /** Hanya ada saat mengubah pengguna dan pengguna yang login boleh melihat log. */
    activities?: ActivityEntry[] | null;
}

interface UserForm {
    name: string;
    email: string;
    role: string;
}

export default function PenggunaForm({ user, roles, activities }: Props) {
    const isEdit = user !== null;
    const { data, setData, post, put, processing, errors } = useForm<Required<UserForm>>({
        name: user?.name ?? '',
        email: user?.email ?? '',
        role: user?.role ?? '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        if (isEdit) {
            put(route('internal.pengaturan.pengguna.update', user.ulid));
        } else {
            post(route('internal.pengaturan.pengguna.store'));
        }
    };

    const title = isEdit ? 'Ubah pengguna' : 'Tambah pengguna';

    return (
        <InternalLayout
            breadcrumbs={[{ title: 'Pengaturan' }, { title: 'Pengguna', href: route('internal.pengaturan.pengguna.index') }, { title: title }]}
        >
            <Head title={title} />

            <PageHeader title={title} description={isEdit ? user.email : 'Buat akun untuk anggota tim internal.'} />

            <section className="bg-surface-container-lowest border-outline-variant max-w-2xl rounded-lg border p-6">
                <form onSubmit={submit} className="flex flex-col gap-5" noValidate>
                    <div className="flex flex-col gap-1.5">
                        <Label htmlFor="name" className="text-label-md">
                            Nama
                        </Label>
                        <Input
                            id="name"
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                            autoFocus
                            autoComplete="off"
                            aria-invalid={Boolean(errors.name)}
                        />
                        <InputError message={errors.name} />
                    </div>

                    <div className="flex flex-col gap-1.5">
                        <Label htmlFor="email" className="text-label-md">
                            Email
                        </Label>
                        <Input
                            id="email"
                            type="email"
                            inputMode="email"
                            value={data.email}
                            onChange={(e) => setData('email', e.target.value)}
                            placeholder="nama@perusahaan.co.id"
                            autoComplete="off"
                            aria-invalid={Boolean(errors.email)}
                        />
                        <InputError message={errors.email} />
                    </div>

                    <div className="flex flex-col gap-1.5">
                        <Label htmlFor="role" className="text-label-md">
                            Role
                        </Label>
                        <NativeSelect
                            id="role"
                            value={data.role}
                            onChange={(e) => setData('role', e.target.value)}
                            disabled={user?.is_self}
                            aria-invalid={Boolean(errors.role)}
                        >
                            <option value="" disabled>
                                Pilih role
                            </option>
                            {roles.map((role) => (
                                <option key={role.value} value={role.value}>
                                    {role.label}
                                </option>
                            ))}
                        </NativeSelect>
                        {user?.is_self && <p className="text-body-sm text-on-surface-variant">Anda tidak dapat mengubah role akun sendiri.</p>}
                        <InputError message={errors.role} />
                    </div>

                    {!isEdit && (
                        <div className="bg-primary-soft text-on-primary-soft text-body-md flex items-start gap-2.5 rounded px-4 py-3">
                            <Info className="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                            <p>Setelah disimpan, pengguna menerima email berisi tautan untuk mengatur password sendiri.</p>
                        </div>
                    )}

                    <div className="flex flex-wrap gap-2">
                        <Button type="submit" disabled={processing}>
                            {processing && <LoaderCircle className="animate-spin" />}
                            {isEdit ? 'Simpan perubahan' : 'Buat akun'}
                        </Button>
                        <Button variant="outline" asChild>
                            <Link href={route('internal.pengaturan.pengguna.index')}>Batal</Link>
                        </Button>
                    </div>
                </form>
            </section>

            {activities && (
                <section className="bg-surface-container-lowest border-outline-variant max-w-2xl rounded-lg border p-6" aria-labelledby="riwayat">
                    <h2 id="riwayat" className="font-heading text-title-md text-on-surface mb-4">
                        Riwayat
                    </h2>
                    <ActivityTimeline activities={activities} />
                </section>
            )}
        </InternalLayout>
    );
}
