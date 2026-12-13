import InputError from '@/components/input-error';
import AkunLayout from '@/components/internal/akun-layout';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { type AuthenticatedSharedData } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/react';
import { CircleNotchIcon } from '@phosphor-icons/react';
import { FormEventHandler } from 'react';

export default function Profil() {
    const { auth } = usePage<AuthenticatedSharedData>().props;

    const { data, setData, patch, errors, processing } = useForm<Required<{ name: string }>>({
        name: auth.user.name,
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        patch(route('internal.akun.update'), { preserveScroll: true });
    };

    return (
        <AkunLayout section="Profil">
            <Head title="Profil" />

            <form onSubmit={submit} className="flex flex-col gap-5" noValidate>
                <div className="flex flex-col gap-1.5">
                    <Label htmlFor="name" className="text-label-md">
                        Nama
                    </Label>
                    <Input
                        id="name"
                        value={data.name}
                        onChange={(e) => setData('name', e.target.value)}
                        required
                        autoComplete="name"
                        aria-invalid={Boolean(errors.name)}
                    />
                    <InputError message={errors.name} />
                </div>

                <dl className="grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt className="text-label-md text-on-surface-variant">Email</dt>
                        <dd className="text-body-md text-on-surface mt-1 break-all">{auth.user.email}</dd>
                    </div>
                    <div>
                        <dt className="text-label-md text-on-surface-variant">Role</dt>
                        <dd className="text-body-md text-on-surface mt-1">{auth.user.role_label}</dd>
                    </div>
                </dl>
                <p className="text-body-sm text-on-surface-variant">Email dan role dikelola oleh Superadmin.</p>

                <div>
                    <Button type="submit" disabled={processing}>
                        {processing && <CircleNotchIcon className="animate-spin" />}
                        Simpan profil
                    </Button>
                </div>
            </form>
        </AkunLayout>
    );
}
