import AppLogoIcon from '@/components/app-logo-icon';
import { Head } from '@inertiajs/react';
import { type ReactNode } from 'react';

/**
 * Pemberitahuan Privasi (FR-PDP-01, FR-PTL-10). Teks final disediakan
 * perusahaan [TBC]; isi di bawah adalah draf sesuai struktur FR-PDP-01.
 */
export default function Privacy() {
    return (
        <main className="bg-surface min-h-svh px-4 py-10 md:py-16">
            <Head title="Pemberitahuan Privasi" />

            <article className="bg-surface-container-lowest border-outline-variant mx-auto flex max-w-2xl flex-col gap-6 rounded-lg border p-6 md:p-10">
                <header className="flex flex-col gap-3">
                    <AppLogoIcon />
                    <h1 className="text-headline-md md:text-headline-lg text-on-surface">Pemberitahuan Privasi</h1>
                    <p className="text-body-md text-on-surface-variant">
                        Pemberitahuan ini menjelaskan bagaimana kami mengelola data pribadi talent (KOL dan Affiliate) yang bekerja sama dengan kami.
                    </p>
                </header>

                <Section title="Data yang kami kumpulkan">
                    <ul className="list-disc pl-5">
                        <li>Identitas dan kontak: nama, email, nomor telepon.</li>
                        <li>Akun sosial media: platform, username, tautan profil, dan jumlah followers.</li>
                        <li>Alamat pengiriman produk.</li>
                        <li>Data pembayaran: NPWP, nama bank, nomor rekening, nama pemilik rekening, serta dokumen KTP dan NPWP.</li>
                        <li>Data kerja sama: kesepakatan, pengiriman produk, konten, dan pembayaran.</li>
                    </ul>
                </Section>

                <Section title="Tujuan penggunaan">
                    <p>
                        Data dipakai untuk mengelola kerja sama: mengirim produk, memantau konten, dan memproses pembayaran kepada Anda. Data tidak
                        dijual dan tidak dipakai untuk tujuan lain tanpa persetujuan Anda.
                    </p>
                </Section>

                <Section title="Siapa yang dapat mengakses">
                    <p>
                        Hanya tim internal yang berwenang. Data rekening, NPWP, dan dokumen identitas hanya dapat dilihat oleh tim Admin dan Finance,
                        disimpan terenkripsi, dan setiap akses ke dokumen identitas dicatat.
                    </p>
                </Section>

                <Section title="Lama penyimpanan">
                    <p>
                        Data disimpan selama kerja sama berlangsung dan sesudahnya selama dibutuhkan untuk kewajiban perpajakan dan akuntansi
                        perusahaan.
                    </p>
                </Section>

                <Section title="Hak Anda">
                    <p>
                        Anda dapat meminta salinan, perbaikan, atau penghapusan data pribadi Anda dengan menghubungi tim kami yang menangani kerja
                        sama Anda. Catatan transaksi tetap disimpan sesuai kewajiban hukum.
                    </p>
                </Section>
            </article>
        </main>
    );
}

function Section({ title, children }: { title: string; children: ReactNode }) {
    return (
        <section className="text-body-md text-on-surface flex flex-col gap-2">
            <h2 className="font-heading text-headline-sm text-on-surface">{title}</h2>
            {children}
        </section>
    );
}
