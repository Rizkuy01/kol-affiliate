import { Head, useForm } from '@inertiajs/react';
import { CircleNotchIcon } from '@phosphor-icons/react';
import { FormEventHandler } from 'react';

import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import GuestLayout from '@/layouts/guest-layout';

export default function ConfirmPassword() {
    const { data, setData, post, processing, errors, reset } = useForm<Required<{ password: string }>>({
        password: '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('password.confirm'), {
            onFinish: () => reset('password'),
        });
    };

    return (
        <GuestLayout title="Konfirmasi password" description="Tindakan ini membutuhkan konfirmasi. Masukkan password Anda untuk melanjutkan.">
            <Head title="Konfirmasi password" />

            <form className="flex flex-col gap-4" onSubmit={submit} noValidate>
                <div className="flex flex-col gap-1.5">
                    <Label htmlFor="password" className="text-label-md">
                        Password
                    </Label>
                    <PasswordInput
                        id="password"
                        autoComplete="current-password"
                        value={data.password}
                        autoFocus
                        onChange={(e) => setData('password', e.target.value)}
                        aria-invalid={Boolean(errors.password)}
                    />
                    <InputError message={errors.password} />
                </div>

                <Button type="submit" className="w-full" disabled={processing}>
                    {processing && <CircleNotchIcon className="animate-spin" />}
                    Konfirmasi
                </Button>
            </form>
        </GuestLayout>
    );
}
