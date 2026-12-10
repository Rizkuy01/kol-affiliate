import { useCopy } from '@/components/internal/shipment/awb-link';
import SectionCard from '@/components/section-card';
import { Button } from '@/components/ui/button';
import { type ShipmentTracking } from '@/types/shipment';
import { Check, Copy, ExternalLink, PackageSearch } from 'lucide-react';

type Props = {
    courier: string | null;
    awb: string | null;
    tracking: ShipmentTracking | null;
};

/**
 * Cek resi di situs resmi ekspedisi (FR-SHP-04). Perjalanan paket tidak disalin ke
 * aplikasi; pelacakan lewat API resmi tiap ekspedisi direncanakan menyusul.
 */
export default function TrackingCard({ courier, awb, tracking }: Props) {
    const { copied, copy } = useCopy(awb);
    const site = courier ?? 'ekspedisi';

    return (
        <SectionCard title="Cek resi" icon={PackageSearch} tone="primary" description="Perjalanan paket dilihat langsung di situs resmi ekspedisi.">
            {!awb ? (
                <p className="border-outline-variant text-body-md text-on-surface-variant rounded-xl border border-dashed px-4 py-6 text-center">
                    Nomor resi belum diisi. Resi wajib diisi saat status diubah ke Dalam pengiriman.
                </p>
            ) : (
                <div className="flex flex-col gap-4">
                    <div className="bg-surface-container-low/70 flex items-center gap-3 rounded-xl px-4 py-3">
                        <div className="min-w-0 flex-1">
                            <p className="text-label-md text-on-surface-variant">{site}</p>
                            <p className="text-title-md text-on-surface font-mono break-all">{awb}</p>
                        </div>
                        <Button type="button" variant="outline" size="sm" onClick={copy} aria-label={`Salin nomor resi ${awb}`}>
                            {copied ? <Check className="text-success" /> : <Copy />}
                            {copied ? 'Disalin' : 'Salin'}
                        </Button>
                    </div>

                    {tracking ? (
                        <>
                            <Button asChild size="lg" className="w-full">
                                <a href={tracking.url} target="_blank" rel="noopener noreferrer" onClick={tracking.direct ? undefined : copy}>
                                    <ExternalLink />
                                    Buka situs {site}
                                    <span className="sr-only">(tab baru)</span>
                                </a>
                            </Button>
                            <p className="text-body-sm text-on-surface-variant" role="status">
                                {tracking.direct
                                    ? 'Halaman lacak resmi langsung menampilkan perjalanan paket untuk resi ini.'
                                    : copied
                                      ? 'Resi sudah disalin. Tempel di kolom lacak pada situs yang terbuka.'
                                      : 'Situs ini meminta resi diisi sendiri; resi otomatis disalin saat tombol diklik.'}
                            </p>
                        </>
                    ) : (
                        <p className="text-body-sm text-on-surface-variant">
                            {site} belum punya halaman lacak publik, atau alamatnya belum diatur di Master data ekspedisi. Gunakan tombol Salin untuk
                            melacak di aplikasi ekspedisi.
                        </p>
                    )}

                    <p className="text-body-sm text-on-surface-variant border-outline-variant border-t pt-3">
                        Status di aplikasi tetap diperbarui manual lewat tombol Ubah status, dan setiap perubahannya tercatat di Riwayat perubahan.
                    </p>
                </div>
            )}
        </SectionCard>
    );
}
