import FormField from '@/components/form-field';
import InputError from '@/components/input-error';
import PageHeader from '@/components/page-header';
import SectionCard from '@/components/section-card';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { Textarea } from '@/components/ui/textarea';
import InternalLayout from '@/layouts/internal-layout';
import { cn } from '@/lib/utils';
import { type Option } from '@/types';
import { type TalentDetail } from '@/types/talent';
import { Head, Link, useForm } from '@inertiajs/react';
import { AtSign, LoaderCircle, Lock, MapPin, NotebookPen, Plus, Trash2, TriangleAlert, UserRound } from 'lucide-react';
import { FormEventHandler, type ComponentProps } from 'react';

interface Props {
    talent: TalentDetail | null;
    statuses: Option[];
    niches: Option[];
    platforms: Option[];
}

type SocialAccountForm = {
    id: number | null;
    platform_id: string;
    username: string;
    url: string;
    followers: string;
};

type AddressForm = {
    id: number | null;
    label: string;
    recipient_name: string;
    phone: string;
    address_line: string;
    city: string;
    province: string;
    postal_code: string;
    is_primary: boolean;
};

type TalentForm = {
    name: string;
    email: string;
    phone: string;
    is_kol: boolean;
    is_affiliate: boolean;
    status: string;
    internal_notes: string;
    niche_ids: string[];
    social_accounts: SocialAccountForm[];
    addresses: AddressForm[];
    confirm_duplicate: boolean;
};

/** "+6281234567890" → "081234567890" agar mudah diubah di form. */
function editablePhone(value: string | null): string {
    if (!value) return '';
    return value.startsWith('+62') ? '0' + value.slice(3) : value;
}

const emptyAccount = (): SocialAccountForm => ({ id: null, platform_id: '', username: '', url: '', followers: '' });

const emptyAddress = (isPrimary: boolean): AddressForm => ({
    id: null,
    label: isPrimary ? 'Rumah' : '',
    recipient_name: '',
    phone: '',
    address_line: '',
    city: '',
    province: '',
    postal_code: '',
    is_primary: isPrimary,
});

export default function TalentFormPage({ talent, statuses, niches, platforms }: Props) {
    const isEdit = talent !== null;

    const { data, setData, transform, post, put, processing, errors } = useForm<TalentForm>({
        name: talent?.name ?? '',
        email: talent?.email ?? '',
        phone: editablePhone(talent?.phone ?? null),
        is_kol: talent?.is_kol ?? false,
        is_affiliate: talent?.is_affiliate ?? false,
        status: talent?.status.value ?? 'prospect',
        internal_notes: talent?.internal_notes ?? '',
        niche_ids: talent?.niches.map((n) => String(n.id)) ?? [],
        social_accounts:
            talent?.social_accounts.map((a) => ({
                id: a.id,
                platform_id: String(a.platform_id),
                username: a.username,
                url: a.url ?? '',
                followers: a.followers === null ? '' : String(a.followers),
            })) ?? [],
        addresses:
            talent?.addresses.map((a) => ({
                id: a.id,
                label: a.label,
                recipient_name: a.recipient_name,
                phone: editablePhone(a.phone),
                address_line: a.address_line,
                city: a.city,
                province: a.province,
                postal_code: a.postal_code ?? '',
                is_primary: a.is_primary,
            })) ?? [],
        confirm_duplicate: false,
    });

    const allErrors = errors as Record<string, string | undefined>;
    const fieldError = (key: string) => allErrors[key];

    const save = (confirmDuplicate: boolean) => {
        transform((form) => ({
            ...form,
            confirm_duplicate: confirmDuplicate,
            social_accounts: form.social_accounts.map((a) => ({ ...a, followers: a.followers === '' ? null : a.followers })),
        }));

        if (isEdit) {
            put(route('internal.talent.update', talent.ulid), { preserveScroll: true });
        } else {
            post(route('internal.talent.store'), { preserveScroll: true });
        }
    };

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        save(false);
    };

    const updateAccount = (index: number, patch: Partial<SocialAccountForm>) =>
        setData(
            'social_accounts',
            data.social_accounts.map((a, i) => (i === index ? { ...a, ...patch } : a)),
        );

    const updateAddress = (index: number, patch: Partial<AddressForm>) =>
        setData(
            'addresses',
            data.addresses.map((a, i) => (i === index ? { ...a, ...patch } : a)),
        );

    const setPrimaryAddress = (index: number) =>
        setData(
            'addresses',
            data.addresses.map((a, i) => ({ ...a, is_primary: i === index })),
        );

    const removeAddress = (index: number) => {
        const next = data.addresses.filter((_, i) => i !== index);
        if (next.length > 0 && !next.some((a) => a.is_primary)) next[0] = { ...next[0], is_primary: true };
        setData('addresses', next);
    };

    const toggleNiche = (id: string, checked: boolean) =>
        setData('niche_ids', checked ? [...data.niche_ids, id] : data.niche_ids.filter((n) => n !== id));

    const title = isEdit ? 'Ubah talent' : 'Tambah talent';
    const cancelHref = isEdit ? route('internal.talent.show', talent.ulid) : route('internal.talent.index');

    return (
        <InternalLayout
            breadcrumbs={[
                { title: 'Talent', href: route('internal.talent.index') },
                ...(isEdit ? [{ title: talent.name, href: route('internal.talent.show', talent.ulid) }] : []),
                { title },
            ]}
        >
            <Head title={title} />

            <PageHeader
                title={title}
                description={isEdit ? talent.name : 'Data rekening, NPWP, dan dokumen identitas diisi di halaman detail setelah talent disimpan.'}
            />

            <form onSubmit={submit} className="flex max-w-3xl flex-col gap-6" noValidate>
                {fieldError('duplicate') && (
                    <div
                        role="alert"
                        className="bg-warning-container text-on-warning-container flex flex-col gap-3 rounded-lg p-4 sm:flex-row sm:items-start"
                    >
                        <TriangleAlert className="mt-0.5 size-5 shrink-0" aria-hidden="true" />
                        <div className="flex-1">
                            <p className="text-title-sm">Periksa kemungkinan data ganda</p>
                            <p className="text-body-md mt-1">{fieldError('duplicate')}</p>
                            <p className="text-body-md mt-1">Jika ini memang talent yang berbeda, Anda tetap dapat menyimpannya.</p>
                        </div>
                        <Button type="button" variant="outline" onClick={() => save(true)} disabled={processing} className="shrink-0">
                            Tetap simpan
                        </Button>
                    </div>
                )}

                <FormSection title="Data dasar" icon={UserRound} description="Identitas, kontak, dan kategori talent.">
                    <FormField id="name" label="Nama" error={fieldError('name')}>
                        <Input
                            id="name"
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                            autoFocus
                            aria-invalid={Boolean(errors.name)}
                        />
                    </FormField>

                    <div className="grid gap-5 sm:grid-cols-2">
                        <FormField id="email" label="Email" optional error={fieldError('email')} hint="Dibutuhkan untuk undangan Portal Talent.">
                            <Input
                                id="email"
                                type="email"
                                inputMode="email"
                                value={data.email}
                                onChange={(e) => setData('email', e.target.value)}
                                autoComplete="off"
                                aria-invalid={Boolean(errors.email)}
                            />
                        </FormField>
                        <FormField id="phone" label="Nomor telepon" optional error={fieldError('phone')}>
                            <Input
                                id="phone"
                                type="tel"
                                inputMode="tel"
                                placeholder="0812-3456-7890"
                                value={data.phone}
                                onChange={(e) => setData('phone', e.target.value)}
                                aria-invalid={Boolean(errors.phone)}
                            />
                        </FormField>
                    </div>

                    <div className="grid gap-5 sm:grid-cols-2">
                        <fieldset className="flex flex-col gap-1.5">
                            <legend className="text-label-md text-on-surface mb-1.5">Tipe</legend>
                            <div className="flex flex-wrap gap-4">
                                <CheckboxField id="is_kol" label="KOL" checked={data.is_kol} onChange={(v) => setData('is_kol', v)} />
                                <CheckboxField
                                    id="is_affiliate"
                                    label="Affiliate"
                                    checked={data.is_affiliate}
                                    onChange={(v) => setData('is_affiliate', v)}
                                />
                            </div>
                            <InputError message={fieldError('type')} />
                        </fieldset>
                        <FormField id="status" label="Status" error={fieldError('status')}>
                            <NativeSelect id="status" value={data.status} onChange={(e) => setData('status', e.target.value)}>
                                {statuses.map((s) => (
                                    <option key={s.value} value={s.value}>
                                        {s.label}
                                    </option>
                                ))}
                            </NativeSelect>
                        </FormField>
                    </div>

                    <fieldset>
                        <legend className="text-label-md text-on-surface mb-2">
                            Niche <span className="text-on-surface-variant font-normal">(boleh lebih dari satu)</span>
                        </legend>
                        {niches.length === 0 ? (
                            <p className="text-body-md text-on-surface-variant">Belum ada niche aktif di master data.</p>
                        ) : (
                            <div className="flex flex-wrap gap-2">
                                {niches.map((niche) => {
                                    const checked = data.niche_ids.includes(niche.value);
                                    return (
                                        <label
                                            key={niche.value}
                                            className={cn(
                                                'text-label-md flex cursor-pointer items-center gap-2 rounded-full border px-3 py-1.5 transition-colors duration-100',
                                                checked
                                                    ? 'border-primary bg-primary-soft text-on-primary-soft'
                                                    : 'border-outline-variant text-on-surface-variant hover:bg-surface-container-low',
                                            )}
                                        >
                                            <input
                                                type="checkbox"
                                                className="sr-only"
                                                checked={checked}
                                                onChange={(e) => toggleNiche(niche.value, e.target.checked)}
                                            />
                                            {niche.label}
                                        </label>
                                    );
                                })}
                            </div>
                        )}
                        <InputError message={Object.entries(allErrors).find(([k]) => k.startsWith('niche_ids'))?.[1]} />
                    </fieldset>
                </FormSection>

                <FormSection
                    title="Akun sosial media"
                    icon={AtSign}
                    tone="violet"
                    action={
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() => setData('social_accounts', [...data.social_accounts, emptyAccount()])}
                        >
                            <Plus />
                            Tambah akun
                        </Button>
                    }
                >
                    {data.social_accounts.length === 0 ? (
                        <p className="text-body-md text-on-surface-variant">Belum ada akun sosial media.</p>
                    ) : (
                        <ul className="flex flex-col gap-4">
                            {data.social_accounts.map((account, index) => {
                                const prefix = `social_accounts.${index}`;
                                return (
                                    <li key={account.id ?? `baru-${index}`} className="border-outline-variant rounded-md border p-4">
                                        <div className="grid gap-4 sm:grid-cols-[180px_1fr]">
                                            <FormField id={`${prefix}.platform_id`} label="Platform" error={fieldError(`${prefix}.platform_id`)}>
                                                <NativeSelect
                                                    id={`${prefix}.platform_id`}
                                                    value={account.platform_id}
                                                    onChange={(e) => updateAccount(index, { platform_id: e.target.value })}
                                                    aria-invalid={Boolean(fieldError(`${prefix}.platform_id`))}
                                                >
                                                    <option value="" disabled>
                                                        Pilih platform
                                                    </option>
                                                    {platforms.map((p) => (
                                                        <option key={p.value} value={p.value}>
                                                            {p.label}
                                                        </option>
                                                    ))}
                                                </NativeSelect>
                                            </FormField>
                                            <FormField id={`${prefix}.username`} label="Username" error={fieldError(`${prefix}.username`)}>
                                                <div className="relative">
                                                    <span
                                                        className="text-on-surface-variant absolute top-1/2 left-3.5 -translate-y-1/2"
                                                        aria-hidden="true"
                                                    >
                                                        @
                                                    </span>
                                                    <Input
                                                        id={`${prefix}.username`}
                                                        className="pl-8"
                                                        value={account.username}
                                                        onChange={(e) => updateAccount(index, { username: e.target.value.replace(/^@/, '') })}
                                                        autoComplete="off"
                                                        aria-invalid={Boolean(fieldError(`${prefix}.username`))}
                                                    />
                                                </div>
                                            </FormField>
                                        </div>
                                        <div className="mt-4 grid gap-4 sm:grid-cols-[1fr_180px_auto] sm:items-end">
                                            <FormField id={`${prefix}.url`} label="URL profil" optional error={fieldError(`${prefix}.url`)}>
                                                <Input
                                                    id={`${prefix}.url`}
                                                    type="url"
                                                    inputMode="url"
                                                    placeholder="https://"
                                                    value={account.url}
                                                    onChange={(e) => updateAccount(index, { url: e.target.value })}
                                                    aria-invalid={Boolean(fieldError(`${prefix}.url`))}
                                                />
                                            </FormField>
                                            <FormField
                                                id={`${prefix}.followers`}
                                                label="Followers"
                                                optional
                                                error={fieldError(`${prefix}.followers`)}
                                            >
                                                <Input
                                                    id={`${prefix}.followers`}
                                                    inputMode="numeric"
                                                    value={account.followers}
                                                    onChange={(e) => updateAccount(index, { followers: e.target.value.replace(/\D/g, '') })}
                                                    aria-invalid={Boolean(fieldError(`${prefix}.followers`))}
                                                />
                                            </FormField>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                className="text-error hover:text-error justify-self-start"
                                                onClick={() =>
                                                    setData(
                                                        'social_accounts',
                                                        data.social_accounts.filter((_, i) => i !== index),
                                                    )
                                                }
                                            >
                                                <Trash2 />
                                                Hapus
                                            </Button>
                                        </div>
                                    </li>
                                );
                            })}
                        </ul>
                    )}
                </FormSection>

                <FormSection
                    title="Alamat pengiriman"
                    icon={MapPin}
                    tone="amber"
                    action={
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() => setData('addresses', [...data.addresses, emptyAddress(data.addresses.length === 0)])}
                        >
                            <Plus />
                            Tambah alamat
                        </Button>
                    }
                >
                    {data.addresses.length === 0 ? (
                        <p className="text-body-md text-on-surface-variant">Belum ada alamat. Alamat dibutuhkan saat membuat pengiriman produk.</p>
                    ) : (
                        <ul className="flex flex-col gap-4">
                            {data.addresses.map((address, index) => {
                                const prefix = `addresses.${index}`;
                                return (
                                    <li
                                        key={address.id ?? `baru-${index}`}
                                        className={cn('rounded-md border p-4', address.is_primary ? 'border-primary' : 'border-outline-variant')}
                                    >
                                        <div className="mb-4 flex flex-wrap items-center justify-between gap-2">
                                            <label className="text-label-lg text-on-surface flex cursor-pointer items-center gap-2">
                                                <input
                                                    type="radio"
                                                    name="primary_address"
                                                    className="accent-primary size-4"
                                                    checked={address.is_primary}
                                                    onChange={() => setPrimaryAddress(index)}
                                                />
                                                <MapPin className="text-on-surface-variant size-4" aria-hidden="true" />
                                                {address.is_primary ? 'Alamat utama' : 'Jadikan alamat utama'}
                                            </label>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                className="text-error hover:text-error"
                                                onClick={() => removeAddress(index)}
                                            >
                                                <Trash2 />
                                                Hapus
                                            </Button>
                                        </div>
                                        <div className="grid gap-4 sm:grid-cols-3">
                                            <FormField id={`${prefix}.label`} label="Label" error={fieldError(`${prefix}.label`)}>
                                                <Input
                                                    id={`${prefix}.label`}
                                                    placeholder="Rumah, Kantor"
                                                    value={address.label}
                                                    onChange={(e) => updateAddress(index, { label: e.target.value })}
                                                    aria-invalid={Boolean(fieldError(`${prefix}.label`))}
                                                />
                                            </FormField>
                                            <FormField
                                                id={`${prefix}.recipient_name`}
                                                label="Nama penerima"
                                                error={fieldError(`${prefix}.recipient_name`)}
                                            >
                                                <Input
                                                    id={`${prefix}.recipient_name`}
                                                    value={address.recipient_name}
                                                    onChange={(e) => updateAddress(index, { recipient_name: e.target.value })}
                                                    aria-invalid={Boolean(fieldError(`${prefix}.recipient_name`))}
                                                />
                                            </FormField>
                                            <FormField id={`${prefix}.phone`} label="Telepon penerima" error={fieldError(`${prefix}.phone`)}>
                                                <Input
                                                    id={`${prefix}.phone`}
                                                    type="tel"
                                                    inputMode="tel"
                                                    value={address.phone}
                                                    onChange={(e) => updateAddress(index, { phone: e.target.value })}
                                                    aria-invalid={Boolean(fieldError(`${prefix}.phone`))}
                                                />
                                            </FormField>
                                        </div>
                                        <div className="mt-4">
                                            <FormField
                                                id={`${prefix}.address_line`}
                                                label="Alamat lengkap"
                                                error={fieldError(`${prefix}.address_line`)}
                                            >
                                                <Textarea
                                                    id={`${prefix}.address_line`}
                                                    rows={2}
                                                    className="min-h-16"
                                                    placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan, kecamatan"
                                                    value={address.address_line}
                                                    onChange={(e) => updateAddress(index, { address_line: e.target.value })}
                                                    aria-invalid={Boolean(fieldError(`${prefix}.address_line`))}
                                                />
                                            </FormField>
                                        </div>
                                        <div className="mt-4 grid gap-4 sm:grid-cols-[1fr_1fr_140px]">
                                            <FormField id={`${prefix}.city`} label="Kota/Kabupaten" error={fieldError(`${prefix}.city`)}>
                                                <Input
                                                    id={`${prefix}.city`}
                                                    value={address.city}
                                                    onChange={(e) => updateAddress(index, { city: e.target.value })}
                                                    aria-invalid={Boolean(fieldError(`${prefix}.city`))}
                                                />
                                            </FormField>
                                            <FormField id={`${prefix}.province`} label="Provinsi" error={fieldError(`${prefix}.province`)}>
                                                <Input
                                                    id={`${prefix}.province`}
                                                    value={address.province}
                                                    onChange={(e) => updateAddress(index, { province: e.target.value })}
                                                    aria-invalid={Boolean(fieldError(`${prefix}.province`))}
                                                />
                                            </FormField>
                                            <FormField
                                                id={`${prefix}.postal_code`}
                                                label="Kode pos"
                                                optional
                                                error={fieldError(`${prefix}.postal_code`)}
                                            >
                                                <Input
                                                    id={`${prefix}.postal_code`}
                                                    inputMode="numeric"
                                                    maxLength={5}
                                                    value={address.postal_code}
                                                    onChange={(e) => updateAddress(index, { postal_code: e.target.value.replace(/\D/g, '') })}
                                                    aria-invalid={Boolean(fieldError(`${prefix}.postal_code`))}
                                                />
                                            </FormField>
                                        </div>
                                    </li>
                                );
                            })}
                        </ul>
                    )}
                </FormSection>

                <FormSection title="Catatan internal" icon={NotebookPen} tone="neutral">
                    <FormField
                        id="internal_notes"
                        label="Catatan"
                        optional
                        error={fieldError('internal_notes')}
                        hint={
                            <span className="inline-flex items-center gap-1">
                                <Lock className="size-3.5" aria-hidden="true" />
                                Hanya untuk tim internal; tidak pernah tampil di Portal Talent.
                            </span>
                        }
                    >
                        <Textarea id="internal_notes" value={data.internal_notes} onChange={(e) => setData('internal_notes', e.target.value)} />
                    </FormField>
                </FormSection>

                <div className="flex flex-wrap gap-2">
                    <Button type="submit" disabled={processing}>
                        {processing && <LoaderCircle className="animate-spin" />}
                        {isEdit ? 'Simpan perubahan' : 'Simpan talent'}
                    </Button>
                    <Button variant="outline" asChild>
                        <Link href={cancelHref}>Batal</Link>
                    </Button>
                </div>
            </form>
        </InternalLayout>
    );
}

function FormSection({ children, ...props }: ComponentProps<typeof SectionCard>) {
    return (
        <SectionCard {...props}>
            <div className="flex flex-col gap-5">{children}</div>
        </SectionCard>
    );
}

function CheckboxField({ id, label, checked, onChange }: { id: string; label: string; checked: boolean; onChange: (value: boolean) => void }) {
    return (
        <div className="flex items-center gap-2">
            <Checkbox id={id} checked={checked} onCheckedChange={(value) => onChange(value === true)} />
            <Label htmlFor={id} className="text-body-md cursor-pointer">
                {label}
            </Label>
        </div>
    );
}
