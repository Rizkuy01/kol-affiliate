import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { type TalentSensitive } from '@/types/talent';
import { useForm } from '@inertiajs/react';
import { CircleNotchIcon, LockKeyIcon } from '@phosphor-icons/react';
import { FormEventHandler, useEffect, type ComponentProps } from 'react';

type SensitiveForm = {
    npwp: string;
    bank_name: string;
    bank_account_number: string;
    bank_account_holder: string;
    ktp_file: File | null;
    npwp_file: File | null;
};

interface Props {
    talentUlid: string;
    sensitive: TalentSensitive;
    open: boolean;
    onOpenChange: (open: boolean) => void;
}

const ACCEPT = '.pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png';

/**
 * Ubah Data Sensitif talent (FR-TAL-03): NPWP, rekening, dan file KTP/NPWP.
 * Nilai disimpan terenkripsi dan tidak masuk activity log.
 */
export default function SensitiveDataDialog({ talentUlid, sensitive, open, onOpenChange }: Props) {
    const initial = (): SensitiveForm => ({
        npwp: sensitive.npwp ?? '',
        bank_name: sensitive.bank_name ?? '',
        bank_account_number: sensitive.bank_account_number ?? '',
        bank_account_holder: sensitive.bank_account_holder ?? '',
        ktp_file: null,
        npwp_file: null,
    });

    const { data, setData, post, processing, errors, reset, clearErrors, setDefaults } = useForm<SensitiveForm>(initial());

    useEffect(() => {
        if (open) {
            setDefaults(initial());
            reset();
            clearErrors();
        }
        // Isi ulang setiap kali dialog dibuka dengan data terbaru.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open]);

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('internal.talent.sensitif.update', talentUlid), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => onOpenChange(false),
        });
    };

    return (
        <Dialog open={open} onOpenChange={(value) => !processing && onOpenChange(value)}>
            <DialogContent className="max-h-[90svh] overflow-y-auto sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle className="font-heading text-headline-sm">Ubah data sensitif</DialogTitle>
                    <DialogDescription className="text-body-md text-on-surface-variant flex items-start gap-1.5">
                        <LockKeyIcon className="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                        Disimpan terenkripsi dan hanya terlihat oleh Admin dan Finance. Nilainya tidak dicatat di riwayat.
                    </DialogDescription>
                </DialogHeader>

                <form id="sensitive-form" onSubmit={submit} className="flex flex-col gap-5" noValidate>
                    <TextField
                        id="npwp"
                        label="NPWP"
                        hint="15 atau 16 digit; tanda baca boleh diketik."
                        value={data.npwp}
                        error={errors.npwp}
                        onChange={(v) => setData('npwp', v)}
                        inputMode="numeric"
                    />

                    <fieldset className="border-outline-variant flex flex-col gap-4 rounded-md border p-4">
                        <legend className="text-label-md text-on-surface px-1">Rekening bank</legend>
                        <TextField
                            id="bank_name"
                            label="Nama bank"
                            value={data.bank_name}
                            error={errors.bank_name}
                            onChange={(v) => setData('bank_name', v)}
                            placeholder="BCA, Mandiri, BRI"
                        />
                        <TextField
                            id="bank_account_number"
                            label="Nomor rekening"
                            value={data.bank_account_number}
                            error={errors.bank_account_number}
                            onChange={(v) => setData('bank_account_number', v)}
                            inputMode="numeric"
                        />
                        <TextField
                            id="bank_account_holder"
                            label="Nama pemilik rekening"
                            value={data.bank_account_holder}
                            error={errors.bank_account_holder}
                            onChange={(v) => setData('bank_account_holder', v)}
                        />
                    </fieldset>

                    <FileField
                        id="ktp_file"
                        label="File KTP"
                        current={sensitive.documents.ktp?.original_name}
                        error={errors.ktp_file}
                        onChange={(file) => setData('ktp_file', file)}
                    />
                    <FileField
                        id="npwp_file"
                        label="File NPWP"
                        current={sensitive.documents.npwp?.original_name}
                        error={errors.npwp_file}
                        onChange={(file) => setData('npwp_file', file)}
                    />
                </form>

                <DialogFooter className="gap-2">
                    <Button variant="outline" onClick={() => onOpenChange(false)} disabled={processing}>
                        Batal
                    </Button>
                    <Button type="submit" form="sensitive-form" disabled={processing}>
                        {processing && <CircleNotchIcon className="animate-spin" />}
                        Simpan
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

function TextField({
    id,
    label,
    value,
    error,
    hint,
    onChange,
    ...props
}: {
    id: string;
    label: string;
    value: string;
    error?: string;
    hint?: string;
    onChange: (value: string) => void;
} & Omit<ComponentProps<'input'>, 'value' | 'onChange' | 'id'>) {
    return (
        <div className="flex flex-col gap-1.5">
            <Label htmlFor={id} className="text-label-md">
                {label} <span className="text-on-surface-variant font-normal">(opsional)</span>
            </Label>
            <Input id={id} value={value} onChange={(e) => onChange(e.target.value)} autoComplete="off" aria-invalid={Boolean(error)} {...props} />
            {hint && <p className="text-body-sm text-on-surface-variant">{hint}</p>}
            <InputError message={error} />
        </div>
    );
}

function FileField({
    id,
    label,
    current,
    error,
    onChange,
}: {
    id: string;
    label: string;
    current?: string;
    error?: string;
    onChange: (file: File | null) => void;
}) {
    return (
        <div className="flex flex-col gap-1.5">
            <Label htmlFor={id} className="text-label-md">
                {label} <span className="text-on-surface-variant font-normal">(opsional)</span>
            </Label>
            <Input
                id={id}
                type="file"
                accept={ACCEPT}
                onChange={(e) => onChange(e.target.files?.[0] ?? null)}
                aria-invalid={Boolean(error)}
                className="h-auto py-2"
            />
            <p className="text-body-sm text-on-surface-variant">
                PDF, JPG, atau PNG, maksimal 5 MB.{current ? ` File saat ini: ${current} — mengunggah file baru akan menggantikannya.` : ''}
            </p>
            <InputError message={error} />
        </div>
    );
}
