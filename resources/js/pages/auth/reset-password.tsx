import { Head, useForm } from '@inertiajs/react';
import { CircleNotchIcon } from '@phosphor-icons/react';
import { FormEventHandler } from 'react';

import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import GuestLayout from '@/layouts/guest-layout';

interface ResetPasswordProps {
    token: string;
    email: string;
}

interface ResetPasswordForm {
    token: string;
    email: string;
    password: string;
    password_confirmation: string;
}

export default function ResetPassword({ token, email }: ResetPasswordProps) {
    const { data, setData, post, processing, errors, reset } = useForm<Required<ResetPasswordForm>>({
        token,
        email,
        password: '',
        password_confirmation: '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('password.store'), {
            onFinish: () => reset('password', 'password_confirmation'),
        });
    };

    return (
        <GuestLayout title="Atur password" description="Buat password baru untuk akun Anda.">
            <Head title="Atur password" />

            <form className="flex flex-col gap-4" onSubmit={submit} noValidate>
                <div className="flex flex-col gap-1.5">
                    <Label htmlFor="email" className="text-label-md">
                        Email
                    </Label>
                    <Input id="email" type="email" autoComplete="email" value={data.email} readOnly className="bg-surface-container-low" />
                    <InputError message={errors.email} />
                </div>

                <div className="flex flex-col gap-1.5">
                    <Label htmlFor="password" className="text-label-md">
                        Password baru
                    </Label>
                    <PasswordInput
                        id="password"
                        autoComplete="new-password"
                        value={data.password}
                        autoFocus
                        onChange={(e) => setData('password', e.target.value)}
                        aria-describedby="password-hint"
                        aria-invalid={Boolean(errors.password)}
                    />
                    <p id="password-hint" className="text-body-sm text-on-surface-variant">
                        Minimal 10 karakter, mengandung huruf dan angka.
                    </p>
                    <InputError message={errors.password} />
                </div>

                <div className="flex flex-col gap-1.5">
                    <Label htmlFor="password_confirmation" className="text-label-md">
                        Konfirmasi password
                    </Label>
                    <PasswordInput
                        id="password_confirmation"
                        autoComplete="new-password"
                        value={data.password_confirmation}
                        onChange={(e) => setData('password_confirmation', e.target.value)}
                        aria-invalid={Boolean(errors.password_confirmation)}
                    />
                    <InputError message={errors.password_confirmation} />
                </div>

                <Button type="submit" className="mt-2 w-full" disabled={processing}>
                    {processing && <CircleNotchIcon className="animate-spin" />}
                    Simpan password
                </Button>
            </form>
        </GuestLayout>
    );
}
