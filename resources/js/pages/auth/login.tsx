import { Head, useForm } from '@inertiajs/react';
import { CircleNotchIcon } from '@phosphor-icons/react';
import { FormEventHandler } from 'react';

import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import GuestLayout from '@/layouts/guest-layout';

interface LoginForm {
    email: string;
    password: string;
    remember: boolean;
}

interface LoginProps {
    status?: string;
    canResetPassword: boolean;
}

export default function Login({ status, canResetPassword }: LoginProps) {
    const { data, setData, post, processing, errors, reset } = useForm<Required<LoginForm>>({
        email: '',
        password: '',
        remember: false,
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('login'), {
            onFinish: () => reset('password'),
        });
    };

    return (
        <GuestLayout title="KOL & Affiliate Management" description="Masuk untuk melanjutkan ke workspace Anda." showAccessNotice>
            <Head title="Masuk" />

            {status && (
                <p role="status" className="bg-success-container text-on-success-container text-body-md rounded px-4 py-3">
                    {status}
                </p>
            )}

            <form className="flex flex-col gap-4" onSubmit={submit} noValidate>
                <div className="flex flex-col gap-1.5">
                    <Label htmlFor="email" className="text-label-md">
                        Email
                    </Label>
                    <Input
                        id="email"
                        type="email"
                        required
                        autoFocus
                        autoComplete="email"
                        inputMode="email"
                        value={data.email}
                        onChange={(e) => setData('email', e.target.value)}
                        placeholder="nama@perusahaan.co.id"
                        aria-invalid={Boolean(errors.email)}
                    />
                    <InputError message={errors.email} />
                </div>

                <div className="flex flex-col gap-1.5">
                    <div className="flex items-center justify-between gap-2">
                        <Label htmlFor="password" className="text-label-md">
                            Password
                        </Label>
                        {canResetPassword && <TextLink href={route('password.request')}>Lupa password?</TextLink>}
                    </div>
                    <PasswordInput
                        id="password"
                        required
                        autoComplete="current-password"
                        value={data.password}
                        onChange={(e) => setData('password', e.target.value)}
                        placeholder="Masukkan password"
                        aria-invalid={Boolean(errors.password)}
                    />
                    <InputError message={errors.password} />
                </div>

                <div className="flex items-center gap-2 pt-1">
                    <Checkbox id="remember" checked={data.remember} onCheckedChange={(checked) => setData('remember', checked === true)} />
                    <Label htmlFor="remember" className="text-body-sm text-on-surface-variant cursor-pointer font-normal">
                        Ingat sesi saya (30 hari)
                    </Label>
                </div>

                <Button type="submit" className="mt-2 w-full" disabled={processing}>
                    {processing && <CircleNotchIcon className="animate-spin" />}
                    Masuk
                </Button>
            </form>
        </GuestLayout>
    );
}
