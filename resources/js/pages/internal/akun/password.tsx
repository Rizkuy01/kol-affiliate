import InputError from '@/components/input-error';
import AkunLayout from '@/components/internal/akun-layout';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Head, useForm } from '@inertiajs/react';
import { CircleNotchIcon } from '@phosphor-icons/react';
import { FormEventHandler } from 'react';

interface PasswordForm {
    current_password: string;
    password: string;
    password_confirmation: string;
}

export default function Password() {
    const { data, setData, errors, put, reset, processing } = useForm<Required<PasswordForm>>({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        put(route('internal.akun.password.update'), {
            preserveScroll: true,
            onSuccess: () => reset(),
            onError: (errors) => {
                if (errors.password) reset('password', 'password_confirmation');
                if (errors.current_password) reset('current_password');
            },
        });
    };

    return (
        <AkunLayout section="Password">
            <Head title="Ubah password" />

            <form onSubmit={submit} className="flex flex-col gap-5" noValidate>
                <div className="flex flex-col gap-1.5">
                    <Label htmlFor="current_password" className="text-label-md">
                        Password saat ini
                    </Label>
                    <PasswordInput
                        id="current_password"
                        value={data.current_password}
                        onChange={(e) => setData('current_password', e.target.value)}
                        autoComplete="current-password"
                        aria-invalid={Boolean(errors.current_password)}
                    />
                    <InputError message={errors.current_password} />
                </div>

                <div className="flex flex-col gap-1.5">
                    <Label htmlFor="password" className="text-label-md">
                        Password baru
                    </Label>
                    <PasswordInput
                        id="password"
                        value={data.password}
                        onChange={(e) => setData('password', e.target.value)}
                        autoComplete="new-password"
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
                        Konfirmasi password baru
                    </Label>
                    <PasswordInput
                        id="password_confirmation"
                        value={data.password_confirmation}
                        onChange={(e) => setData('password_confirmation', e.target.value)}
                        autoComplete="new-password"
                        aria-invalid={Boolean(errors.password_confirmation)}
                    />
                    <InputError message={errors.password_confirmation} />
                </div>

                <div>
                    <Button type="submit" disabled={processing}>
                        {processing && <CircleNotchIcon className="animate-spin" />}
                        Ubah password
                    </Button>
                </div>
            </form>
        </AkunLayout>
    );
}
