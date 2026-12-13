import AppLogoIcon from '@/components/app-logo-icon';
import { Button } from '@/components/ui/button';
import { Head, Link } from '@inertiajs/react';
import { ArrowLeftIcon, CheckIcon, CopyIcon } from '@phosphor-icons/react';
import { useState } from 'react';

interface Props {
    status: 403 | 404 | 429 | 500 | 503;
    /** Kode error untuk dilaporkan ke Superadmin (hanya 5xx). */
    reference: string | null;
    /** Beranda sesuai pengguna: dashboard, portal, atau login. */
    home: string;
}

const MESSAGES: Record<Props['status'], { title: string; body: string }> = {
    403: {
        title: 'Anda tidak memiliki akses',
        body: 'Halaman atau tindakan ini tidak termasuk hak akses role Anda. Hubungi Superadmin bila Anda memerlukannya.',
    },
    404: {
        title: 'Halaman tidak ditemukan',
        body: 'Alamatnya mungkin salah ketik, atau datanya sudah dihapus.',
    },
    429: {
        title: 'Terlalu banyak permintaan',
        body: 'Tunggu sekitar satu menit, lalu coba lagi.',
    },
    500: {
        title: 'Terjadi kesalahan di server',
        body: 'Kesalahan ini sudah tercatat otomatis dan Superadmin diberi tahu. Coba lagi beberapa saat lagi.',
    },
    503: {
        title: 'Sistem sedang dalam pemeliharaan',
        body: 'Kami sedang melakukan pembaruan. Silakan kembali beberapa menit lagi.',
    },
};

/** Halaman error bergaya aplikasi (dirender dari exception handler di bootstrap/app.php). */
export default function ErrorPage({ status, reference, home }: Props) {
    const message = MESSAGES[status] ?? MESSAGES[500];
    const [copied, setCopied] = useState(false);

    const copy = async () => {
        if (!reference) return;
        try {
            await navigator.clipboard.writeText(reference);
            setCopied(true);
            setTimeout(() => setCopied(false), 2000);
        } catch {
            setCopied(false);
        }
    };

    return (
        <main className="bg-surface flex min-h-svh flex-col items-center justify-center p-6">
            <Head title={message.title} />

            <div className="flex w-full max-w-md flex-col items-start gap-6">
                <AppLogoIcon />

                <div>
                    <p className="text-mono-md text-on-surface-variant font-mono">Error {status}</p>
                    <h1 className="text-headline-lg text-on-surface mt-2 text-balance">{message.title}</h1>
                    <p className="text-body-lg text-on-surface-variant mt-2 text-pretty">{message.body}</p>
                </div>

                {reference && (
                    <div className="border-outline-variant bg-surface-container-lowest flex w-full items-center justify-between gap-3 rounded-xl border px-4 py-3">
                        <div className="min-w-0">
                            <p className="text-label-md text-on-surface-variant">Kode error</p>
                            <p className="text-mono-md text-on-surface font-mono">{reference}</p>
                        </div>
                        <Button type="button" variant="outline" size="sm" onClick={copy}>
                            {copied ? <CheckIcon /> : <CopyIcon />} {copied ? 'Tersalin' : 'Salin'}
                        </Button>
                    </div>
                )}

                <div className="flex flex-wrap gap-2">
                    <Button asChild>
                        <Link href={home}>Ke halaman utama</Link>
                    </Button>
                    <Button type="button" variant="outline" onClick={() => window.history.back()}>
                        <ArrowLeftIcon /> Kembali
                    </Button>
                </div>
            </div>
        </main>
    );
}
