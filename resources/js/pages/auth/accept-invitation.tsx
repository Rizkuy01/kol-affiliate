import { Head, useForm } from '@inertiajs/react';
import { CircleNotchIcon } from '@phosphor-icons/react';
import { FormEventHandler } from 'react';

import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import GuestLayout from '@/layouts/guest-layout';

interface Props {
    token: string;
    name: string;
    email: string;
}

type AcceptForm = {
    password: string;
    password_confirmation: string;
    privacy: boolean;
};

/** Aktivasi akun portal dari tautan undangan (FR-INV-04). */
export default function AcceptInvitation({ token, name, email }: Props) {
    const { data, setData, post, processing, errors, reset } = useForm<AcceptForm>({
        password: '',
        password_confirmation: '',
        privacy: false,
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('invitation.store', token), {
            onFinish: () => reset('password', 'password_confirmation'),
        });
    };

    return (
        <GuestLayout title={`Halo, ${name}`} description="Buat password untuk mengaktifkan akun Portal Talent Anda.">
            <Head title="Aktivasi akun" />

            <form className="flex flex-col gap-4" onSubmit={submit} noValidate>
                <div className="flex flex-col gap-1.5">
                    <Label htmlFor="email" className="text-label-md">
                        Email
                    </Label>
                    <Input id="email" type="email" autoComplete="username" value={email} readOnly className="bg-surface-container-low" />
                </div>

                <div className="flex flex-col gap-1.5">
                    <Label htmlFor="password" className="text-label-md">
                        Password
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

                <div className="flex flex-col gap-1.5">
                    <div className="flex items-start gap-2.5">
                        <Checkbox
                            id="privacy"
                            className="mt-0.5"
                            checked={data.privacy}
                            onCheckedChange={(value) => setData('privacy', value === true)}
                            aria-invalid={Boolean(errors.privacy)}
                        />
                        <Label htmlFor="privacy" className="text-body-md text-on-surface cursor-pointer leading-snug font-normal">
                            Saya telah membaca dan menyetujui{' '}
                            <a
                                href={route('privacy')}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="text-primary font-semibold underline-offset-2 hover:underline"
                            >
                                Pemberitahuan Privasi
                            </a>
                            .
                        </Label>
                    </div>
                    <InputError message={errors.privacy} />
                </div>

                <Button type="submit" className="mt-2 w-full" disabled={processing}>
                    {processing && <CircleNotchIcon className="animate-spin" />}
                    Aktifkan akun
                </Button>
            </form>
        </GuestLayout>
    );
}
