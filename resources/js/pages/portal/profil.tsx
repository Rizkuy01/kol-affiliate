import ConfirmDialog from '@/components/confirm-dialog';
import InitialsAvatar from '@/components/initials-avatar';
import InputError from '@/components/input-error';
import PortalSheet, { PortalFormField } from '@/components/portal/portal-sheet';
import { PortalSection } from '@/components/portal/portal-ui';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import PortalLayout from '@/layouts/portal-layout';
import { formatPhone } from '@/lib/format';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { AtSign, ChevronRight, KeyRound, LogOut, MapPin, Pencil, Phone, Plus, ShieldCheck, Star, Trash2 } from 'lucide-react';
import { useEffect, useState, type FormEventHandler } from 'react';

interface Address {
    id: number;
    label: string;
    recipient_name: string;
    phone: string;
    address_line: string;
    city: string;
    province: string;
    postal_code: string | null;
    is_primary: boolean;
}

interface Props {
    profile: {
        name: string;
        email: string;
        phone: string | null;
        types: string[];
        social_accounts: { id: number; platform: string | null; username: string; url: string | null }[];
    };
    addresses: Address[];
    maxAddresses: number;
}

/** Profil talent di portal (FR-PTL-09/10): kontak, alamat pengiriman, password, privasi. */
export default function PortalProfile({ profile, addresses, maxAddresses }: Props) {
    const [phoneOpen, setPhoneOpen] = useState(false);
    const [passwordOpen, setPasswordOpen] = useState(false);
    const [editing, setEditing] = useState<Address | 'new' | null>(null);
    const [deleting, setDeleting] = useState<Address | null>(null);
    const [busy, setBusy] = useState(false);
    const addressError = usePage().props.errors?.address as string | undefined;

    const setPrimary = (address: Address) => router.post(route('portal.profil.alamat.utama', address.id), {}, { preserveScroll: true });

    const destroy = () => {
        if (!deleting) return;
        router.delete(route('portal.profil.alamat.destroy', deleting.id), {
            preserveScroll: true,
            onStart: () => setBusy(true),
            onFinish: () => {
                setBusy(false);
                setDeleting(null);
            },
        });
    };

    return (
        <PortalLayout title="Profil">
            <Head title="Profil" />

            <section className="panel flex items-center gap-4 p-4">
                <InitialsAvatar name={profile.name} size="lg" />
                <div className="min-w-0">
                    <h1 className="text-headline-sm text-on-surface truncate">{profile.name}</h1>
                    <p className="text-body-md text-on-surface-variant truncate">{profile.email}</p>
                    {profile.types.length > 0 && (
                        <div className="mt-1.5 flex gap-1.5">
                            {profile.types.map((type) => (
                                <Badge key={type} variant="secondary">
                                    {type}
                                </Badge>
                            ))}
                        </div>
                    )}
                </div>
            </section>

            <PortalSection title="Kontak">
                <div className="panel flex items-center gap-3 p-4">
                    <span className="bg-sky-soft text-on-sky-soft flex size-10 shrink-0 items-center justify-center rounded-xl" aria-hidden="true">
                        <Phone className="size-5" />
                    </span>
                    <div className="min-w-0 flex-1">
                        <p className="text-body-sm text-on-surface-variant">Nomor telepon / WhatsApp</p>
                        <p className="text-title-sm text-on-surface tabular">{profile.phone ? formatPhone(profile.phone) : 'Belum diisi'}</p>
                    </div>
                    <Button variant="outline" className="h-11" onClick={() => setPhoneOpen(true)}>
                        <Pencil />
                        Ubah
                    </Button>
                </div>
            </PortalSection>

            <PortalSection title="Alamat pengiriman">
                <p className="text-body-md text-on-surface-variant -mt-1 px-1">
                    Produk dikirim ke alamat utama. Perubahan alamat langsung dikabarkan ke tim.
                </p>
                {addresses.length === 0 && (
                    <div className="panel text-body-md text-on-surface-variant p-4">Belum ada alamat. Tambahkan agar tim bisa mengirim produk.</div>
                )}
                {addresses.map((address) => (
                    <article
                        key={address.id}
                        className={address.is_primary ? 'panel border-primary/40 flex flex-col gap-3 p-4' : 'panel flex flex-col gap-3 p-4'}
                    >
                        <div className="flex items-start gap-3">
                            <span
                                className="bg-emerald-soft text-on-emerald-soft flex size-10 shrink-0 items-center justify-center rounded-xl"
                                aria-hidden="true"
                            >
                                <MapPin className="size-5" />
                            </span>
                            <div className="min-w-0 flex-1">
                                <p className="text-title-sm text-on-surface flex flex-wrap items-center gap-2">
                                    {address.label}
                                    {address.is_primary && <Badge variant="primary">Utama</Badge>}
                                </p>
                                <p className="text-body-md text-on-surface">
                                    {address.recipient_name} · <span className="tabular">{formatPhone(address.phone)}</span>
                                </p>
                                <p className="text-body-md text-on-surface-variant whitespace-pre-line">
                                    {address.address_line}
                                    {'\n'}
                                    {[address.city, address.province, address.postal_code].filter(Boolean).join(', ')}
                                </p>
                            </div>
                        </div>
                        <div className="grid grid-cols-2 gap-2">
                            <Button variant="outline" className={address.is_primary ? 'col-span-2 h-11' : 'h-11'} onClick={() => setEditing(address)}>
                                <Pencil />
                                Ubah
                            </Button>
                            {!address.is_primary && (
                                <Button variant="outline" className="h-11" onClick={() => setPrimary(address)}>
                                    <Star />
                                    Jadikan utama
                                </Button>
                            )}
                            {!address.is_primary && (
                                <Button variant="ghost" className="text-error hover:text-error col-span-2 h-11" onClick={() => setDeleting(address)}>
                                    <Trash2 />
                                    Hapus alamat
                                </Button>
                            )}
                        </div>
                    </article>
                ))}
                <InputError message={addressError} className="px-1" />
                {addresses.length < maxAddresses && (
                    <Button variant="outline" className="h-12 border-dashed text-base" onClick={() => setEditing('new')}>
                        <Plus />
                        Tambah alamat
                    </Button>
                )}
            </PortalSection>

            {profile.social_accounts.length > 0 && (
                <PortalSection title="Akun sosial media">
                    <ul className="panel divide-outline-variant/60 divide-y">
                        {profile.social_accounts.map((account) => (
                            <li key={account.id} className="flex items-center gap-3 px-4 py-3">
                                <AtSign className="text-on-surface-variant size-4 shrink-0" aria-hidden="true" />
                                <span className="text-body-md text-on-surface min-w-0 flex-1 truncate">
                                    {account.platform} · @{account.username}
                                </span>
                            </li>
                        ))}
                    </ul>
                    <p className="text-body-sm text-on-surface-variant px-1">
                        Untuk mengubah nama, email, rekening, atau akun sosial media, hubungi tim.
                    </p>
                </PortalSection>
            )}

            <PortalSection title="Keamanan & privasi">
                <div className="panel divide-outline-variant/60 flex flex-col divide-y">
                    <button type="button" onClick={() => setPasswordOpen(true)} className="flex min-h-14 items-center gap-3 px-4 py-3 text-left">
                        <KeyRound className="text-on-surface-variant size-5 shrink-0" aria-hidden="true" />
                        <span className="text-body-lg text-on-surface flex-1">Ganti password</span>
                        <ChevronRight className="text-on-surface-variant size-4" aria-hidden="true" />
                    </button>
                    <a href={route('privacy')} className="flex min-h-14 items-center gap-3 px-4 py-3">
                        <ShieldCheck className="text-on-surface-variant size-5 shrink-0" aria-hidden="true" />
                        <span className="text-body-lg text-on-surface flex-1">Pemberitahuan Privasi</span>
                        <ChevronRight className="text-on-surface-variant size-4" aria-hidden="true" />
                    </a>
                    <Link
                        href={route('logout')}
                        method="post"
                        as="button"
                        className="text-error flex min-h-14 items-center gap-3 px-4 py-3 text-left"
                    >
                        <LogOut className="size-5 shrink-0" aria-hidden="true" />
                        <span className="text-body-lg flex-1">Keluar</span>
                    </Link>
                </div>
            </PortalSection>

            <PhoneSheet open={phoneOpen} onClose={() => setPhoneOpen(false)} phone={profile.phone} />
            <PasswordSheet open={passwordOpen} onClose={() => setPasswordOpen(false)} />
            <AddressSheet address={editing} onClose={() => setEditing(null)} defaultName={profile.name} defaultPhone={profile.phone} />
            <ConfirmDialog
                open={deleting !== null}
                onOpenChange={(open) => !open && setDeleting(null)}
                title="Hapus alamat?"
                description={deleting ? `${deleting.label} · ${deleting.address_line}` : ''}
                confirmLabel="Hapus"
                onConfirm={destroy}
                processing={busy}
                destructive
            />
        </PortalLayout>
    );
}

function PhoneSheet({ open, onClose, phone }: { open: boolean; onClose: () => void; phone: string | null }) {
    const { data, setData, patch, processing, errors, clearErrors } = useForm({ phone: '' });

    useEffect(() => {
        if (!open) return;
        clearErrors();
        setData('phone', phone ? formatPhone(phone) : '');
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open]);

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        patch(route('portal.profil.telepon'), { preserveScroll: true, onSuccess: () => onClose() });
    };

    return (
        <PortalSheet
            open={open}
            onClose={onClose}
            title="Ubah nomor telepon"
            description="Dipakai tim untuk menghubungi Anda."
            formId="phone-form"
            submitLabel="Simpan"
            processing={processing}
        >
            <form id="phone-form" onSubmit={submit} noValidate>
                <PortalFormField id="phone" label="Nomor telepon / WhatsApp" error={errors.phone}>
                    <Input
                        id="phone"
                        type="tel"
                        inputMode="tel"
                        autoComplete="tel"
                        className="h-12 text-base"
                        value={data.phone}
                        onChange={(e) => setData('phone', e.target.value)}
                        placeholder="0812-3456-7890"
                        aria-invalid={Boolean(errors.phone)}
                    />
                </PortalFormField>
            </form>
        </PortalSheet>
    );
}

function PasswordSheet({ open, onClose }: { open: boolean; onClose: () => void }) {
    const { data, setData, put, processing, errors, reset, clearErrors } = useForm({ current_password: '', password: '', password_confirmation: '' });

    useEffect(() => {
        if (!open) return;
        clearErrors();
        reset();
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open]);

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        put(route('portal.profil.password'), {
            preserveScroll: true,
            onSuccess: () => onClose(),
            onError: () => reset('password', 'password_confirmation'),
        });
    };

    return (
        <PortalSheet
            open={open}
            onClose={onClose}
            title="Ganti password"
            description="Minimal 8 karakter."
            formId="password-form"
            submitLabel="Simpan password"
            processing={processing}
        >
            <form id="password-form" onSubmit={submit} className="flex flex-col gap-4" noValidate>
                <PortalFormField id="current_password" label="Password saat ini" error={errors.current_password}>
                    <Input
                        id="current_password"
                        type="password"
                        autoComplete="current-password"
                        className="h-12 text-base"
                        value={data.current_password}
                        onChange={(e) => setData('current_password', e.target.value)}
                        aria-invalid={Boolean(errors.current_password)}
                    />
                </PortalFormField>
                <PortalFormField id="new_password" label="Password baru" error={errors.password}>
                    <Input
                        id="new_password"
                        type="password"
                        autoComplete="new-password"
                        className="h-12 text-base"
                        value={data.password}
                        onChange={(e) => setData('password', e.target.value)}
                        aria-invalid={Boolean(errors.password)}
                    />
                </PortalFormField>
                <PortalFormField id="password_confirmation" label="Ulangi password baru" error={errors.password_confirmation}>
                    <Input
                        id="password_confirmation"
                        type="password"
                        autoComplete="new-password"
                        className="h-12 text-base"
                        value={data.password_confirmation}
                        onChange={(e) => setData('password_confirmation', e.target.value)}
                    />
                </PortalFormField>
            </form>
        </PortalSheet>
    );
}

const EMPTY_ADDRESS = { label: '', recipient_name: '', phone: '', address_line: '', city: '', province: '', postal_code: '', is_primary: false };

function AddressSheet({
    address,
    onClose,
    defaultName,
    defaultPhone,
}: {
    address: Address | 'new' | null;
    onClose: () => void;
    defaultName: string;
    defaultPhone: string | null;
}) {
    const open = address !== null;
    const editing = address !== null && address !== 'new' ? address : null;
    const { data, setData, post, put, processing, errors, clearErrors } = useForm({ ...EMPTY_ADDRESS });

    useEffect(() => {
        if (!open) return;
        clearErrors();
        setData(
            editing
                ? { ...editing, phone: formatPhone(editing.phone), postal_code: editing.postal_code ?? '' }
                : { ...EMPTY_ADDRESS, recipient_name: defaultName, phone: defaultPhone ? formatPhone(defaultPhone) : '' },
        );
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [address]);

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        const options = { preserveScroll: true, onSuccess: () => onClose() };
        if (editing) put(route('portal.profil.alamat.update', editing.id), options);
        else post(route('portal.profil.alamat.store'), options);
    };

    const field = (key: keyof typeof EMPTY_ADDRESS) => ({
        id: `address-${key}`,
        value: data[key] as string,
        onChange: (e: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement>) => setData(key, e.target.value),
        'aria-invalid': Boolean(errors[key]),
    });

    return (
        <PortalSheet
            open={open}
            onClose={onClose}
            title={editing ? 'Ubah alamat' : 'Tambah alamat'}
            description="Pastikan alamat lengkap agar paket tidak salah kirim."
            formId="address-form"
            submitLabel={editing ? 'Simpan alamat' : 'Tambah alamat'}
            processing={processing}
        >
            <form id="address-form" onSubmit={submit} className="flex flex-col gap-4" noValidate>
                <PortalFormField id="address-label" label="Label" error={errors.label}>
                    <Input {...field('label')} className="h-12 text-base" placeholder="mis. Rumah, Kantor, Kos" maxLength={50} />
                </PortalFormField>
                <PortalFormField id="address-recipient_name" label="Nama penerima" error={errors.recipient_name}>
                    <Input {...field('recipient_name')} autoComplete="name" className="h-12 text-base" />
                </PortalFormField>
                <PortalFormField id="address-phone" label="Telepon penerima" error={errors.phone}>
                    <Input
                        {...field('phone')}
                        type="tel"
                        inputMode="tel"
                        autoComplete="tel"
                        className="h-12 text-base"
                        placeholder="0812-3456-7890"
                    />
                </PortalFormField>
                <PortalFormField id="address-address_line" label="Alamat lengkap" error={errors.address_line}>
                    <Textarea
                        {...field('address_line')}
                        rows={3}
                        autoComplete="street-address"
                        className="text-base"
                        placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan, kecamatan"
                    />
                </PortalFormField>
                <div className="grid grid-cols-2 gap-3">
                    <PortalFormField id="address-city" label="Kota/kabupaten" error={errors.city}>
                        <Input {...field('city')} autoComplete="address-level2" className="h-12 text-base" />
                    </PortalFormField>
                    <PortalFormField id="address-postal_code" label="Kode pos" optional error={errors.postal_code}>
                        <Input {...field('postal_code')} inputMode="numeric" autoComplete="postal-code" maxLength={5} className="h-12 text-base" />
                    </PortalFormField>
                </div>
                <PortalFormField id="address-province" label="Provinsi" error={errors.province}>
                    <Input {...field('province')} autoComplete="address-level1" className="h-12 text-base" />
                </PortalFormField>
                {!(editing?.is_primary ?? false) && (
                    <label htmlFor="address-is_primary" className="flex min-h-11 items-center gap-3">
                        <Checkbox
                            id="address-is_primary"
                            checked={data.is_primary}
                            onCheckedChange={(value) => setData('is_primary', value === true)}
                        />
                        <span className="text-body-md text-on-surface">Jadikan alamat utama</span>
                    </label>
                )}
            </form>
        </PortalSheet>
    );
}
