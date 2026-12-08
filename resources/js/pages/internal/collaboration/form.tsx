import FormField from '@/components/form-field';
import QuickTalentDialog from '@/components/internal/collaboration/quick-talent-dialog';
import TalentPicker from '@/components/internal/collaboration/talent-picker';
import PageHeader from '@/components/page-header';
import SectionCard from '@/components/section-card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { NativeSelect } from '@/components/ui/native-select';
import { Textarea } from '@/components/ui/textarea';
import InternalLayout from '@/layouts/internal-layout';
import { cn } from '@/lib/utils';
import { type Option } from '@/types';
import { type Collaboration, type TalentOption } from '@/types/collaboration';
import { Head, Link, useForm } from '@inertiajs/react';
import { Handshake, LoaderCircle, Lock, MessageSquareText } from 'lucide-react';
import { useState, type FormEventHandler } from 'react';

interface Props {
    collaboration: Collaboration | null;
    initialTalent: TalentOption | null;
    initialCampaignId: number | null;
    defaultPicId: number;
    types: Option[];
    campaigns: Option[];
    pics: Option[];
    canCreateTalent: boolean;
}

type CollaborationForm = {
    talent_id: string;
    campaign_id: string;
    type: string;
    agreement_date: string;
    pic_user_id: string;
    internal_notes: string;
    notes_for_talent: string;
};

/** Jenis awal mengikuti tipe talent: Affiliate jika talent hanya Affiliate. */
const suggestedType = (talent: TalentOption) => (talent.is_affiliate && !talent.is_kol ? 'affiliate' : 'kol');

export default function CollaborationFormPage({
    collaboration,
    initialTalent,
    initialCampaignId,
    defaultPicId,
    types,
    campaigns,
    pics,
    canCreateTalent,
}: Props) {
    const isEdit = collaboration !== null;
    const [talent, setTalent] = useState<TalentOption | null>(initialTalent);
    const [quickOpen, setQuickOpen] = useState(false);
    const [quickName, setQuickName] = useState('');

    const { data, setData, post, put, processing, errors } = useForm<CollaborationForm>({
        talent_id: initialTalent ? String(initialTalent.id) : '',
        campaign_id: initialCampaignId ? String(initialCampaignId) : '',
        type: collaboration?.type.value ?? (initialTalent ? suggestedType(initialTalent) : 'kol'),
        agreement_date: collaboration?.agreement_date ?? '',
        pic_user_id: String(collaboration?.pic?.id ?? defaultPicId),
        internal_notes: collaboration?.internal_notes ?? '',
        notes_for_talent: collaboration?.notes_for_talent ?? '',
    });

    const selectTalent = (next: TalentOption | null) => {
        setTalent(next);
        setData((current) => ({
            ...current,
            talent_id: next ? String(next.id) : '',
            // Saat membuat baru, jenis mengikuti tipe talent yang dipilih.
            type: next && !isEdit ? suggestedType(next) : current.type,
        }));
    };

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        if (collaboration) {
            put(route('internal.collaboration.update', collaboration.ulid), { preserveScroll: true });
        } else {
            post(route('internal.collaboration.store'), { preserveScroll: true });
        }
    };

    const title = isEdit ? 'Ubah kerja sama' : 'Buat kerja sama';
    const cancelHref = collaboration ? route('internal.collaboration.show', collaboration.ulid) : route('internal.collaboration.index');
    const typeMismatch =
        talent &&
        ((data.type === 'kol' && !talent.is_kol) || (data.type === 'affiliate' && !talent.is_affiliate)) &&
        (talent.is_kol || talent.is_affiliate);

    return (
        <InternalLayout
            breadcrumbs={[
                { title: 'Kerja sama', href: route('internal.collaboration.index') },
                ...(collaboration ? [{ title: collaboration.reference_no, href: cancelHref }] : []),
                { title: isEdit ? 'Ubah' : 'Buat kerja sama' },
            ]}
        >
            <Head title={title} />

            <PageHeader
                title={title}
                description={
                    isEdit
                        ? `${collaboration.reference_no} · status ${collaboration.status.label}`
                        : 'Kerja sama baru disimpan sebagai Draft dan mendapat nomor referensi otomatis.'
                }
            />

            <form onSubmit={submit} className="flex max-w-3xl flex-col gap-6" noValidate>
                <SectionCard title="Kesepakatan" icon={Handshake} description="Talent, campaign, jenis, dan penanggung jawab.">
                    <div className="flex flex-col gap-5">
                        <FormField id="talent" label="Talent" error={errors.talent_id}>
                            <TalentPicker
                                id="talent"
                                value={talent}
                                onChange={selectTalent}
                                invalid={Boolean(errors.talent_id)}
                                onCreateNew={
                                    canCreateTalent
                                        ? (name) => {
                                              setQuickName(name);
                                              setQuickOpen(true);
                                          }
                                        : undefined
                                }
                            />
                        </FormField>

                        <FormField
                            id="campaign_id"
                            label="Campaign"
                            optional
                            error={errors.campaign_id}
                            hint="Hanya campaign Draft atau Berjalan yang dapat dipilih."
                        >
                            <NativeSelect
                                id="campaign_id"
                                value={data.campaign_id}
                                onChange={(e) => setData('campaign_id', e.target.value)}
                                aria-invalid={Boolean(errors.campaign_id)}
                            >
                                <option value="">Tanpa campaign</option>
                                {campaigns.map((campaign) => (
                                    <option key={campaign.value} value={campaign.value}>
                                        {campaign.label}
                                    </option>
                                ))}
                            </NativeSelect>
                        </FormField>

                        <div className="grid gap-5 sm:grid-cols-2">
                            <fieldset className="flex flex-col gap-1.5">
                                <legend className="text-label-md mb-1.5">Jenis kerja sama</legend>
                                <div className="bg-surface-container inline-flex gap-1 self-start rounded-xl p-1" role="radiogroup">
                                    {types.map((type) => (
                                        <button
                                            key={type.value}
                                            type="button"
                                            role="radio"
                                            aria-checked={data.type === type.value}
                                            onClick={() => setData('type', type.value)}
                                            className={cn(
                                                'text-label-lg rounded-lg px-4 py-1.5 transition-colors',
                                                data.type === type.value
                                                    ? 'bg-surface-container-lowest text-on-surface shadow-sm'
                                                    : 'text-on-surface-variant hover:text-on-surface',
                                            )}
                                        >
                                            {type.label}
                                        </button>
                                    ))}
                                </div>
                                {typeMismatch && (
                                    <p className="text-body-sm text-on-warning-container">
                                        Talent ini tercatat sebagai {talent.type_label}. Periksa kembali jenis kerja samanya.
                                    </p>
                                )}
                            </fieldset>

                            <FormField id="agreement_date" label="Tanggal kesepakatan" optional error={errors.agreement_date}>
                                <Input
                                    id="agreement_date"
                                    type="date"
                                    value={data.agreement_date}
                                    onChange={(e) => setData('agreement_date', e.target.value)}
                                    aria-invalid={Boolean(errors.agreement_date)}
                                />
                            </FormField>
                        </div>

                        <FormField id="pic_user_id" label="PIC" error={errors.pic_user_id}>
                            <NativeSelect
                                id="pic_user_id"
                                value={data.pic_user_id}
                                onChange={(e) => setData('pic_user_id', e.target.value)}
                                aria-invalid={Boolean(errors.pic_user_id)}
                            >
                                {pics.map((pic) => (
                                    <option key={pic.value} value={pic.value}>
                                        {pic.label}
                                    </option>
                                ))}
                            </NativeSelect>
                        </FormField>
                    </div>
                </SectionCard>

                <SectionCard title="Catatan" icon={MessageSquareText} tone="amber">
                    <div className="flex flex-col gap-5">
                        <FormField
                            id="notes_for_talent"
                            label="Catatan untuk talent"
                            optional
                            error={errors.notes_for_talent}
                            hint="Tampil di Portal Talent, mis. arahan konten atau kode voucher."
                        >
                            <Textarea
                                id="notes_for_talent"
                                value={data.notes_for_talent}
                                onChange={(e) => setData('notes_for_talent', e.target.value)}
                                aria-invalid={Boolean(errors.notes_for_talent)}
                            />
                        </FormField>
                        <FormField
                            id="internal_notes"
                            label="Catatan internal"
                            optional
                            error={errors.internal_notes}
                            hint={
                                <span className="inline-flex items-center gap-1">
                                    <Lock className="size-3.5" aria-hidden="true" />
                                    Hanya untuk tim internal; tidak pernah tampil di Portal Talent.
                                </span>
                            }
                        >
                            <Textarea
                                id="internal_notes"
                                value={data.internal_notes}
                                onChange={(e) => setData('internal_notes', e.target.value)}
                                aria-invalid={Boolean(errors.internal_notes)}
                            />
                        </FormField>
                    </div>
                </SectionCard>

                <div className="flex flex-wrap gap-2">
                    <Button type="submit" disabled={processing}>
                        {processing && <LoaderCircle className="animate-spin" />}
                        {isEdit ? 'Simpan perubahan' : 'Simpan sebagai Draft'}
                    </Button>
                    <Button variant="outline" asChild>
                        <Link href={cancelHref}>Batal</Link>
                    </Button>
                </div>
            </form>

            {canCreateTalent && <QuickTalentDialog open={quickOpen} onOpenChange={setQuickOpen} initialName={quickName} onCreated={selectTalent} />}
        </InternalLayout>
    );
}
