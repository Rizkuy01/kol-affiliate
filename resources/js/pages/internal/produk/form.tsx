import FormField from '@/components/form-field';
import { imageError, ImageManager, NewImagePicker } from '@/components/internal/product/product-images';
import PageHeader from '@/components/page-header';
import SectionCard from '@/components/section-card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import InternalLayout from '@/layouts/internal-layout';
import { type ImageRules, type ProductDetail } from '@/types/product';
import { Head, Link, useForm } from '@inertiajs/react';
import { FileText, Images, LoaderCircle, Package } from 'lucide-react';
import { type FormEventHandler } from 'react';

interface Props {
    product: ProductDetail | null;
    categories: string[];
    imageRules: ImageRules;
}

type ProductForm = {
    sku: string;
    name: string;
    category: string;
    reference_value: string;
    description: string;
    composition: string;
    images: File[];
};

/** Tambah atau ubah produk beserta detail dan gambarnya. */
export default function ProductFormPage({ product, categories, imageRules }: Props) {
    const isEdit = product !== null;

    const { data, setData, post, put, processing, errors } = useForm<ProductForm>({
        sku: product?.sku ?? '',
        name: product?.name ?? '',
        category: product?.category ?? '',
        reference_value: product ? String(product.reference_value) : '',
        description: product?.description ?? '',
        composition: product?.composition ?? '',
        images: [],
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        if (product) {
            // Gambar produk lama dikelola terpisah oleh ImageManager.
            put(route('internal.produk.update', product.ulid), { preserveScroll: true });
        } else {
            post(route('internal.produk.store'), { preserveScroll: true, forceFormData: true });
        }
    };

    const title = isEdit ? 'Ubah produk' : 'Tambah produk';
    const cancelHref = product ? route('internal.produk.show', product.ulid) : route('internal.produk.index');

    return (
        <InternalLayout
            breadcrumbs={[
                { title: 'Produk', href: route('internal.produk.index') },
                ...(product ? [{ title: product.sku, href: cancelHref }] : []),
                { title: isEdit ? 'Ubah' : 'Tambah produk' },
            ]}
        >
            <Head title={title} />

            <PageHeader
                title={title}
                description={isEdit ? `${product.sku} · ${product.name}` : 'Produk barter yang nantinya dapat dialokasikan ke kerja sama.'}
            />

            <form onSubmit={submit} className="flex max-w-4xl flex-col gap-6" noValidate>
                <SectionCard title="Informasi produk" icon={Package} description="SKU, nama, kategori, dan harga.">
                    <div className="grid gap-5 sm:grid-cols-[200px_1fr]">
                        <FormField id="sku" label="SKU" error={errors.sku} hint="Huruf, angka, dan - _ . /">
                            <Input
                                id="sku"
                                value={data.sku}
                                className="font-mono uppercase"
                                autoFocus={!isEdit}
                                maxLength={50}
                                onChange={(e) => setData('sku', e.target.value.toUpperCase())}
                                aria-invalid={Boolean(errors.sku)}
                            />
                        </FormField>
                        <FormField id="name" label="Nama produk" error={errors.name}>
                            <Input
                                id="name"
                                value={data.name}
                                maxLength={150}
                                onChange={(e) => setData('name', e.target.value)}
                                aria-invalid={Boolean(errors.name)}
                            />
                        </FormField>
                        <FormField id="category" label="Kategori" optional error={errors.category}>
                            <Input
                                id="category"
                                list="category-options"
                                value={data.category}
                                placeholder="mis. Skincare"
                                maxLength={100}
                                onChange={(e) => setData('category', e.target.value)}
                                aria-invalid={Boolean(errors.category)}
                            />
                            <datalist id="category-options">
                                {categories.map((category) => (
                                    <option key={category} value={category} />
                                ))}
                            </datalist>
                        </FormField>
                        <FormField
                            id="reference_value"
                            label="Harga per pcs (Rp)"
                            error={errors.reference_value}
                            hint={
                                isEdit
                                    ? 'Dipakai sebagai nilai awal barter. Mengubah harga tidak mengubah nilai pada alokasi yang sudah ada.'
                                    : 'Dipakai sebagai nilai awal barter saat produk dialokasikan.'
                            }
                        >
                            <Input
                                id="reference_value"
                                type="number"
                                min={0}
                                step={1000}
                                inputMode="numeric"
                                className="tabular sm:max-w-60"
                                value={data.reference_value}
                                onChange={(e) => setData('reference_value', e.target.value)}
                                aria-invalid={Boolean(errors.reference_value)}
                            />
                        </FormField>
                    </div>
                </SectionCard>

                <SectionCard
                    title="Deskripsi & komposisi"
                    icon={FileText}
                    tone="violet"
                    description="Baris baru tetap dipertahankan saat ditampilkan."
                >
                    <div className="flex flex-col gap-5">
                        <FormField id="description" label="Deskripsi" optional error={errors.description}>
                            <Textarea
                                id="description"
                                rows={5}
                                maxLength={5000}
                                placeholder="Manfaat, cara pakai, ukuran, varian, dan informasi lain untuk talent."
                                value={data.description}
                                onChange={(e) => setData('description', e.target.value)}
                                aria-invalid={Boolean(errors.description)}
                            />
                        </FormField>
                        <FormField id="composition" label="Komposisi" optional error={errors.composition}>
                            <Textarea
                                id="composition"
                                rows={4}
                                maxLength={5000}
                                placeholder="mis. Aqua, Niacinamide, Ascorbic Acid, …"
                                value={data.composition}
                                onChange={(e) => setData('composition', e.target.value)}
                                aria-invalid={Boolean(errors.composition)}
                            />
                        </FormField>
                    </div>
                </SectionCard>

                <SectionCard
                    title="Gambar"
                    icon={Images}
                    tone="sky"
                    description={isEdit ? 'Perubahan gambar langsung tersimpan.' : 'Gambar diunggah saat produk disimpan.'}
                >
                    {product ? (
                        <ImageManager productUlid={product.ulid} images={product.images} rules={imageRules} />
                    ) : (
                        <NewImagePicker
                            files={data.images}
                            onChange={(files) => setData('images', files)}
                            rules={imageRules}
                            error={imageError(errors)}
                        />
                    )}
                </SectionCard>

                <div className="flex flex-wrap gap-2">
                    <Button type="submit" disabled={processing}>
                        {processing && <LoaderCircle className="animate-spin" />}
                        {isEdit ? 'Simpan perubahan' : 'Simpan produk'}
                    </Button>
                    <Button variant="outline" asChild>
                        <Link href={cancelHref}>{isEdit ? 'Kembali' : 'Batal'}</Link>
                    </Button>
                </div>
            </form>
        </InternalLayout>
    );
}
