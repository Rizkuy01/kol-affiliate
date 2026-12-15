import InputError from '@/components/input-error';
import SectionCard from '@/components/section-card';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useForm } from '@inertiajs/react';
import { CircleNotchIcon, UserMinusIcon } from '@phosphor-icons/react';
import { useState, type FormEventHandler } from 'react';

const REMOVED = [
    'nama, email, dan nomor telepon',
    'akun sosial media dan semua alamat',
    'NPWP, data rekening, dan file KTP/NPWP',
    'nama dan alamat penerima di pengiriman',
    'nomor rekening di pengajuan pembayaran',
    'akun portal (dinonaktifkan, tidak bisa login lagi)',
];

const KEPT = [
    'kerja sama, alokasi produk, dan konten',
    'angka pembayaran beserta nama penerima dan bank',
    'laporan dan riwayat, dengan data pribadi diganti [dianonimkan]',
];

/**
 * FR-PDP-03/04: anonimisasi talent. Tidak dapat dibatalkan, butuh ketik ulang nama
 * talent dan alasan, dan tercatat di riwayat.
 */
export default function AnonymizeTalentCard({ talentUlid, talentName, blocker }: { talentUlid: string; talentName: string; blocker: string | null }) {
    const [open, setOpen] = useState(false);
    const { data, setData, post, processing, errors, reset, clearErrors } = useForm({ confirm_name: '', reason: '' });
    const matches = data.confirm_name.trim() === talentName.trim();

    const close = (next: boolean) => {
        if (processing) return;
        setOpen(next);
        if (!next) {
            reset();
            clearErrors();
        }
    };

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('internal.talent.anonimkan', talentUlid), { preserveScroll: true, onSuccess: () => close(false) });
    };

    return (
        <SectionCard title="Zona berbahaya">
            <div className="flex flex-col gap-3">
                <p className="text-body-md text-on-surface-variant">
                    Anonimkan talent atas permintaan pemilik data (UU PDP). Identitas dan data pribadinya dihapus permanen.
                </p>
                {blocker && (
                    <p className="text-body-sm bg-warning-container text-on-warning-container rounded-lg px-3 py-2" role="status">
                        {blocker}
                    </p>
                )}
                <Button
                    variant="outline"
                    className="text-error hover:text-error self-start"
                    disabled={blocker !== null}
                    onClick={() => setOpen(true)}
                >
                    <UserMinusIcon />
                    Anonimkan talent
                </Button>
            </div>

            <Dialog open={open} onOpenChange={close}>
                <DialogContent className="max-w-lg">
                    <form onSubmit={submit} className="flex flex-col gap-5">
                        <DialogHeader>
                            <DialogTitle>Anonimkan {talentName}?</DialogTitle>
                            <DialogDescription>Tindakan ini tidak dapat dibatalkan.</DialogDescription>
                        </DialogHeader>

                        <div className="text-body-sm grid gap-4 sm:grid-cols-2">
                            <div>
                                <p className="text-label-md text-error">Dihapus permanen</p>
                                <ul className="text-on-surface mt-1.5 list-disc space-y-1 pl-4">
                                    {REMOVED.map((item) => (
                                        <li key={item}>{item}</li>
                                    ))}
                                </ul>
                            </div>
                            <div>
                                <p className="text-label-md text-on-surface-variant">Tetap tersimpan</p>
                                <ul className="text-on-surface mt-1.5 list-disc space-y-1 pl-4">
                                    {KEPT.map((item) => (
                                        <li key={item}>{item}</li>
                                    ))}
                                </ul>
                            </div>
                        </div>

                        <div className="flex flex-col gap-1.5">
                            <Label htmlFor="anonymize-reason">Alasan</Label>
                            <Textarea
                                id="anonymize-reason"
                                value={data.reason}
                                onChange={(e) => setData('reason', e.target.value)}
                                placeholder="Mis. permintaan penghapusan data dari talent lewat email tanggal ..."
                                maxLength={500}
                                rows={3}
                                aria-invalid={errors.reason ? true : undefined}
                            />
                            <InputError message={errors.reason} />
                        </div>

                        <div className="flex flex-col gap-1.5">
                            <Label htmlFor="anonymize-confirm">
                                Ketik <strong className="text-on-surface">{talentName}</strong> untuk mengonfirmasi
                            </Label>
                            <Input
                                id="anonymize-confirm"
                                value={data.confirm_name}
                                onChange={(e) => setData('confirm_name', e.target.value)}
                                autoComplete="off"
                                spellCheck={false}
                                aria-invalid={errors.confirm_name ? true : undefined}
                            />
                            <InputError message={errors.confirm_name} />
                        </div>

                        <DialogFooter className="gap-2">
                            <Button type="button" variant="outline" onClick={() => close(false)} disabled={processing}>
                                Batal
                            </Button>
                            <Button type="submit" variant="destructive" disabled={!matches || data.reason.trim() === '' || processing}>
                                {processing && <CircleNotchIcon className="animate-spin" />}
                                Anonimkan permanen
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </SectionCard>
    );
}
