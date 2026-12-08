import PageHeader from '@/components/page-header';
import InternalLayout from '@/layouts/internal-layout';
import { type AuthenticatedSharedData } from '@/types';
import { Head, usePage } from '@inertiajs/react';
import { Hourglass } from 'lucide-react';

/**
 * Dashboard sesuai role (FR-DSH-01..05). Kartu ringkasan diisi seiring modul
 * operasional selesai dikerjakan.
 */
export default function Dashboard() {
    const { auth } = usePage<AuthenticatedSharedData>().props;

    return (
        <InternalLayout breadcrumbs={[{ title: 'Dashboard' }]}>
            <Head title="Dashboard" />

            <PageHeader title={`Halo, ${auth.user.name}`} description={`Anda masuk sebagai ${auth.user.role_label}.`} />

            <section className="bg-surface-container-lowest border-outline-variant flex items-start gap-3 rounded-lg border p-6">
                <span className="bg-primary-soft text-primary flex size-10 shrink-0 items-center justify-center rounded-md">
                    <Hourglass className="size-5" aria-hidden="true" />
                </span>
                <div>
                    <h2 className="text-title-md text-on-surface">Ringkasan belum tersedia</h2>
                    <p className="text-body-md text-on-surface-variant mt-1">
                        Kartu ringkasan dan daftar pekerjaan akan tampil di sini setelah modul Talent, Collaboration, Pengiriman, Konten, dan
                        Pembayaran tersedia.
                    </p>
                </div>
            </section>
        </InternalLayout>
    );
}
