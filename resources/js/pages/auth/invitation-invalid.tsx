import { Head, Link } from '@inertiajs/react';
import { LinkIcon } from '@phosphor-icons/react';

import { Button } from '@/components/ui/button';
import GuestLayout from '@/layouts/guest-layout';

interface Props {
    reason: 'invalid' | 'used' | 'revoked' | 'expired';
}

/** FR-INV-06: pesan jelas tanpa menyebut apakah email terdaftar. */
const MESSAGES: Record<Props['reason'], { title: string; body: string }> = {
    expired: {
        title: 'Undangan sudah kedaluwarsa',
        body: 'Masa berlaku tautan undangan sudah habis. Hubungi admin untuk meminta undangan baru.',
    },
    used: {
        title: 'Undangan sudah dipakai',
        body: 'Akun dari undangan ini sudah aktif. Silakan login dengan email dan password Anda.',
    },
    revoked: {
        title: 'Undangan sudah diganti',
        body: 'Admin telah mengirim undangan yang lebih baru. Gunakan tautan dari email undangan terakhir.',
    },
    invalid: {
        title: 'Tautan tidak valid',
        body: 'Pastikan Anda membuka tautan lengkap dari email undangan, atau hubungi admin untuk undangan baru.',
    },
};

export default function InvitationInvalid({ reason }: Props) {
    const message = MESSAGES[reason];

    return (
        <GuestLayout title={message.title}>
            <Head title={message.title} />

            <div className="flex flex-col items-center gap-4 text-center">
                <span
                    className="bg-warning-container text-on-warning-container flex size-12 items-center justify-center rounded-full"
                    aria-hidden="true"
                >
                    <LinkIcon className="size-5" />
                </span>
                <p className="text-body-md text-on-surface-variant text-pretty">{message.body}</p>
                <Button asChild variant={reason === 'used' ? 'default' : 'outline'} className="w-full">
                    <Link href={route('login')}>Ke halaman login</Link>
                </Button>
            </div>
        </GuestLayout>
    );
}
