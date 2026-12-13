import { Head, useForm } from '@inertiajs/react';
import { CircleNotchIcon } from '@phosphor-icons/react';
import { FormEventHandler } from 'react';

import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import GuestLayout from '@/layouts/guest-layout';

export default function ForgotPassword({ status }: { status?: string }) {
    const { data, setData, post, processing, errors } = useForm<Required<{ email: string }>>({
        email: '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('password.email'));
    };

    return (
        <GuestLayout title="Lupa password" description="Masukkan email akun Anda. Kami akan mengirim tautan untuk mengatur ulang password.">
            <Head title="Lupa password" />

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
                        autoComplete="email"
                        inputMode="email"
                        value={data.email}
                        autoFocus
                        onChange={(e) => setData('email', e.target.value)}
                        placeholder="nama@perusahaan.co.id"
                        aria-invalid={Boolean(errors.email)}
                    />
                    <InputError message={errors.email} />
                </div>

                <Button type="submit" className="w-full" disabled={processing}>
                    {processing && <CircleNotchIcon className="animate-spin" />}
                    Kirim tautan atur ulang
                </Button>
            </form>

            <p className="text-body-md text-on-surface-variant text-center">
                Ingat password Anda? <TextLink href={route('login')}>Kembali ke halaman masuk</TextLink>
            </p>
        </GuestLayout>
    );
}
