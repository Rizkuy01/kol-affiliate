import FormField from '@/components/form-field';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { requestJson, ValidationError } from '@/lib/http';
import { type TalentOption } from '@/types/collaboration';
import { CircleNotchIcon, WarningIcon } from '@phosphor-icons/react';
import { useEffect, useState, type FormEvent } from 'react';

interface Props {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    initialName: string;
    onCreated: (talent: TalentOption) => void;
}

const emptyForm = (name: string) => ({ name, email: '', phone: '', is_kol: true, is_affiliate: false });

/**
 * Tambah talent cepat dari form collaboration (FR-COL-02): nama, kontak, dan tipe.
 * Profil lengkap dapat dilengkapi nanti di halaman talent.
 */
export default function QuickTalentDialog({ open, onOpenChange, initialName, onCreated }: Props) {
    const [form, setForm] = useState(emptyForm(initialName));
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);

    useEffect(() => {
        if (open) {
            setForm(emptyForm(initialName));
            setErrors({});
        }
    }, [open, initialName]);

    const submit = async (e: FormEvent, confirmDuplicate = false) => {
        e.preventDefault();
        setProcessing(true);
        setErrors({});
        try {
            const talent = await requestJson<TalentOption>(route('internal.talent.quick-store'), {
                method: 'POST',
                body: { ...form, confirm_duplicate: confirmDuplicate },
            });
            onCreated(talent);
            onOpenChange(false);
        } catch (error) {
            setErrors(error instanceof ValidationError ? error.errors : { form: 'Talent gagal disimpan. Coba lagi.' });
        } finally {
            setProcessing(false);
        }
    };

    return (
        <Dialog open={open} onOpenChange={(value) => !processing && onOpenChange(value)}>
            <DialogContent className="sm:max-w-lg">
                <form onSubmit={(e) => submit(e)} className="flex flex-col gap-5" noValidate>
                    <DialogHeader>
                        <DialogTitle>Tambah talent baru</DialogTitle>
                        <DialogDescription>
                            Isi data dasar. Akun sosial, alamat, dan data lainnya dapat dilengkapi di halaman talent.
                        </DialogDescription>
                    </DialogHeader>

                    {errors.duplicate && (
                        <div className="bg-warning-container text-on-warning-container flex flex-col gap-3 rounded-xl p-3" role="alert">
                            <p className="text-body-md flex gap-2">
                                <WarningIcon className="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                                {errors.duplicate}
                            </p>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                className="self-start"
                                disabled={processing}
                                onClick={(e) => submit(e, true)}
                            >
                                Tetap tambahkan
                            </Button>
                        </div>
                    )}

                    <FormField id="quick-name" label="Nama" error={errors.name}>
                        <Input
                            id="quick-name"
                            value={form.name}
                            onChange={(e) => setForm({ ...form, name: e.target.value })}
                            autoFocus
                            aria-invalid={Boolean(errors.name)}
                        />
                    </FormField>
                    <div className="grid gap-5 sm:grid-cols-2">
                        <FormField id="quick-phone" label="Nomor telepon" optional error={errors.phone}>
                            <Input
                                id="quick-phone"
                                type="tel"
                                inputMode="tel"
                                placeholder="0812-3456-7890"
                                value={form.phone}
                                onChange={(e) => setForm({ ...form, phone: e.target.value })}
                                aria-invalid={Boolean(errors.phone)}
                            />
                        </FormField>
                        <FormField id="quick-email" label="Email" optional error={errors.email}>
                            <Input
                                id="quick-email"
                                type="email"
                                inputMode="email"
                                value={form.email}
                                onChange={(e) => setForm({ ...form, email: e.target.value })}
                                aria-invalid={Boolean(errors.email)}
                            />
                        </FormField>
                    </div>
                    <fieldset className="flex flex-col gap-2">
                        <legend className="text-label-md mb-2">Tipe</legend>
                        <div className="flex gap-6">
                            {(['is_kol', 'is_affiliate'] as const).map((key) => (
                                <div key={key} className="flex items-center gap-2">
                                    <Checkbox
                                        id={`quick-${key}`}
                                        checked={form[key]}
                                        onCheckedChange={(v) => setForm({ ...form, [key]: v === true })}
                                    />
                                    <Label htmlFor={`quick-${key}`} className="text-body-md cursor-pointer">
                                        {key === 'is_kol' ? 'KOL' : 'Affiliate'}
                                    </Label>
                                </div>
                            ))}
                        </div>
                        <InputError message={errors.is_kol} />
                    </fieldset>

                    <InputError message={errors.form} />

                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={() => onOpenChange(false)} disabled={processing}>
                            Batal
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {processing && <CircleNotchIcon className="animate-spin" />}
                            Simpan & pilih
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
