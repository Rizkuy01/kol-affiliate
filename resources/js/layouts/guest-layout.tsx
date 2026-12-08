import AppLogoIcon from '@/components/app-logo-icon';
import { ShieldCheck } from 'lucide-react';
import { type ReactNode } from 'react';

interface GuestLayoutProps {
    children: ReactNode;
    title: string;
    description?: string;
    /** Tampilkan catatan bahwa pendaftaran publik tidak tersedia. */
    showAccessNotice?: boolean;
}

/**
 * Layout halaman bersama: /login, /forgot-password, /reset-password (SRS §3.3).
 * Mengacu pada mockup ref/auth_login_*.html.
 */
export default function GuestLayout({ children, title, description, showAccessNotice = false }: GuestLayoutProps) {
    return (
        <main className="bg-surface relative isolate flex min-h-svh flex-col items-center justify-center overflow-hidden p-6">
            <div className="pointer-events-none absolute inset-0 -z-10" aria-hidden="true">
                <div className="absolute -top-40 left-1/2 size-[560px] -translate-x-1/2 rounded-full bg-[#bfe8f3]/60 blur-3xl" />
                <div className="absolute -right-32 -bottom-40 size-[420px] rounded-full bg-[#e4dcff]/60 blur-3xl" />
                <div className="absolute inset-0 bg-[radial-gradient(circle_at_1px_1px,rgb(15_23_42/0.05)_1px,transparent_0)] [background-size:22px_22px]" />
            </div>
            <div className="flex w-full max-w-md flex-col gap-6">
                <div className="flex flex-col items-center gap-3 text-center">
                    <AppLogoIcon size="lg" />
                    <div>
                        <h1 className="text-headline-md text-on-surface">{title}</h1>
                        {description && <p className="text-body-md text-on-surface-variant mt-1">{description}</p>}
                    </div>
                </div>

                <section className="panel flex flex-col gap-6 p-6 shadow-[var(--shadow-raised)] md:p-8">
                    {children}

                    {showAccessNotice && (
                        <div className="border-outline-variant flex items-start gap-2.5 border-t pt-4">
                            <ShieldCheck className="text-primary mt-0.5 size-4 shrink-0" aria-hidden="true" />
                            <p className="text-body-sm text-on-surface-variant text-pretty">
                                Akun internal dikelola oleh Superadmin. Akun talent diaktifkan melalui undangan Admin; pendaftaran publik tidak
                                tersedia.
                            </p>
                        </div>
                    )}
                </section>
            </div>
        </main>
    );
}
