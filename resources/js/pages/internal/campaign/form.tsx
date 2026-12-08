import FormField from '@/components/form-field';
import PageHeader from '@/components/page-header';
import SectionCard from '@/components/section-card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { NativeSelect } from '@/components/ui/native-select';
import { Textarea } from '@/components/ui/textarea';
import InternalLayout from '@/layouts/internal-layout';
import { type Option } from '@/types';
import { type Campaign } from '@/types/campaign';
import { Head, Link, useForm } from '@inertiajs/react';
import { CalendarRange, LoaderCircle, Megaphone } from 'lucide-react';
import { type FormEventHandler } from 'react';

interface Props {
    campaign: Campaign | null;
    defaultPicId: number;
    pics: Option[];
}

type CampaignForm = {
    name: string;
    description: string;
    objective: string;
    start_date: string;
    end_date: string;
    pic_user_id: string;
};

export default function CampaignFormPage({ campaign, defaultPicId, pics }: Props) {
    const isEdit = campaign !== null;

    const { data, setData, post, put, processing, errors } = useForm<CampaignForm>({
        name: campaign?.name ?? '',
        description: campaign?.description ?? '',
        objective: campaign?.objective ?? '',
        start_date: campaign?.start_date ?? '',
        end_date: campaign?.end_date ?? '',
        pic_user_id: String(campaign?.pic?.id ?? defaultPicId),
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        if (campaign) {
            put(route('internal.campaign.update', campaign.ulid), { preserveScroll: true });
        } else {
            post(route('internal.campaign.store'), { preserveScroll: true });
        }
    };

    const title = isEdit ? 'Ubah campaign' : 'Buat campaign';
    const cancelHref = campaign ? route('internal.campaign.show', campaign.ulid) : route('internal.campaign.index');

    return (
        <InternalLayout
            breadcrumbs={[
                { title: 'Campaign', href: route('internal.campaign.index') },
                ...(campaign ? [{ title: campaign.code, href: cancelHref }] : []),
                { title: isEdit ? 'Ubah' : 'Buat campaign' },
            ]}
        >
            <Head title={title} />

            <PageHeader
                title={title}
                description={
                    isEdit
                        ? `${campaign.code} · status ${campaign.status.label}`
                        : 'Campaign baru disimpan sebagai Draft dan mendapat kode otomatis. Aktifkan dari halaman detail saat siap berjalan.'
                }
            />

            <form onSubmit={submit} className="flex max-w-3xl flex-col gap-6" noValidate>
                <SectionCard title="Informasi campaign" icon={Megaphone} description="Nama, tujuan, dan penanggung jawab.">
                    <div className="flex flex-col gap-5">
                        <FormField id="name" label="Nama campaign" error={errors.name}>
                            <Input
                                id="name"
                                value={data.name}
                                onChange={(e) => setData('name', e.target.value)}
                                autoFocus
                                maxLength={150}
                                aria-invalid={Boolean(errors.name)}
                            />
                        </FormField>

                        <FormField
                            id="objective"
                            label="Tujuan"
                            optional
                            error={errors.objective}
                            hint="Contoh: meningkatkan penjualan produk X lewat affiliate."
                        >
                            <Textarea
                                id="objective"
                                rows={2}
                                value={data.objective}
                                onChange={(e) => setData('objective', e.target.value)}
                                aria-invalid={Boolean(errors.objective)}
                            />
                        </FormField>

                        <FormField id="description" label="Deskripsi" optional error={errors.description}>
                            <Textarea
                                id="description"
                                value={data.description}
                                onChange={(e) => setData('description', e.target.value)}
                                aria-invalid={Boolean(errors.description)}
                            />
                        </FormField>

                        <FormField id="pic_user_id" label="PIC" error={errors.pic_user_id} hint="Penanggung jawab campaign dari tim internal.">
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

                <SectionCard title="Periode" icon={CalendarRange} tone="sky" description="Tanggal selesai tidak boleh sebelum tanggal mulai.">
                    <div className="grid gap-5 sm:grid-cols-2">
                        <FormField id="start_date" label="Tanggal mulai" error={errors.start_date}>
                            <Input
                                id="start_date"
                                type="date"
                                value={data.start_date}
                                onChange={(e) => setData('start_date', e.target.value)}
                                aria-invalid={Boolean(errors.start_date)}
                            />
                        </FormField>
                        <FormField id="end_date" label="Tanggal selesai" error={errors.end_date}>
                            <Input
                                id="end_date"
                                type="date"
                                min={data.start_date || undefined}
                                value={data.end_date}
                                onChange={(e) => setData('end_date', e.target.value)}
                                aria-invalid={Boolean(errors.end_date)}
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
        </InternalLayout>
    );
}
