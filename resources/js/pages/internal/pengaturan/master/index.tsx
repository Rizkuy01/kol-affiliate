import ConfirmDialog from '@/components/confirm-dialog';
import MasterDataFormDialog, { type MasterDataJenis, type MasterDataRow } from '@/components/internal/master-data-form-dialog';
import PageHeader from '@/components/page-header';
import Pagination from '@/components/pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import InternalLayout from '@/layouts/internal-layout';
import { cn } from '@/lib/utils';
import { type Option, type Paginated } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { Pencil, Plus, Power, Search } from 'lucide-react';
import { FormEventHandler, useState } from 'react';

interface Filters {
    cari: string;
    status: string;
}

interface Props {
    jenis: MasterDataJenis;
    types: Option[];
    rows: Paginated<MasterDataRow>;
    filters: Filters;
    canManage: boolean;
    documentCategories: Option[];
}

export default function MasterDataIndex({ jenis, types, rows, filters, canManage, documentCategories }: Props) {
    const [form, setForm] = useState<Filters>(filters);
    const [editing, setEditing] = useState<MasterDataRow | null>(null);
    const [formOpen, setFormOpen] = useState(false);
    const [toggling, setToggling] = useState<MasterDataRow | null>(null);
    const [processing, setProcessing] = useState(false);

    const applyFilters = (next: Filters) => {
        const query = Object.fromEntries(Object.entries(next).filter(([, value]) => value !== ''));
        router.get(route('internal.pengaturan.master.index', { jenis: jenis.value }), query, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const submitSearch: FormEventHandler = (e) => {
        e.preventDefault();
        applyFilters(form);
    };

    const openForm = (row: MasterDataRow | null) => {
        setEditing(row);
        setFormOpen(true);
    };

    const confirmToggle = () => {
        if (!toggling) return;
        router.patch(
            route('internal.pengaturan.master.status', { jenis: jenis.value, id: toggling.id }),
            {},
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => {
                    setProcessing(false);
                    setToggling(null);
                },
            },
        );
    };

    const docLabel = (value: string) => documentCategories.find((c) => c.value === value)?.label ?? value;
    const showTracking = jenis.extra_fields.includes('tracking_url_template');
    const showDocuments = jenis.extra_fields.includes('required_document_categories');
    const hasFilters = filters.cari !== '' || filters.status !== '';

    return (
        <InternalLayout breadcrumbs={[{ title: 'Pengaturan' }, { title: 'Master data' }, { title: jenis.label }]}>
            <Head title={`Master data — ${jenis.label}`} />

            <PageHeader
                title="Master data"
                description={
                    canManage
                        ? 'Kelola daftar pilihan yang dipakai di seluruh aplikasi.'
                        : 'Daftar pilihan yang dipakai di seluruh aplikasi. Hanya Superadmin yang dapat mengubahnya.'
                }
                actions={
                    canManage && (
                        <Button onClick={() => openForm(null)}>
                            <Plus />
                            Tambah {jenis.label}
                        </Button>
                    )
                }
            />

            <nav aria-label="Jenis master data" className="border-outline-variant -mx-4 overflow-x-auto border-b px-4 md:mx-0 md:px-0">
                <ul className="flex min-w-max gap-1">
                    {types.map((type) => {
                        const active = type.value === jenis.value;
                        return (
                            <li key={type.value}>
                                <Link
                                    href={route('internal.pengaturan.master.index', { jenis: type.value })}
                                    aria-current={active ? 'page' : undefined}
                                    className={cn(
                                        'text-label-lg -mb-px block border-b-2 px-4 py-2.5 whitespace-nowrap transition-colors duration-100',
                                        active ? 'border-primary text-primary' : 'text-on-surface-variant hover:text-on-surface border-transparent',
                                    )}
                                >
                                    {type.label}
                                </Link>
                            </li>
                        );
                    })}
                </ul>
            </nav>

            <section className="bg-surface-container-lowest border-outline-variant rounded-lg border">
                <div className="border-outline-variant border-b p-4">
                    <p className="text-body-md text-on-surface-variant">{jenis.description}</p>
                    <form onSubmit={submitSearch} className="mt-3 grid gap-3 md:grid-cols-[1fr_200px]">
                        <div>
                            <Label htmlFor="cari" className="sr-only">
                                Cari {jenis.label}
                            </Label>
                            <div className="relative">
                                <Search className="text-on-surface-variant absolute top-1/2 left-3 size-4 -translate-y-1/2" aria-hidden="true" />
                                <Input
                                    id="cari"
                                    type="search"
                                    placeholder="Cari nama atau kode, lalu tekan Enter"
                                    className="pl-9"
                                    value={form.cari}
                                    onChange={(e) => setForm({ ...form, cari: e.target.value })}
                                />
                            </div>
                        </div>
                        <div>
                            <Label htmlFor="status" className="sr-only">
                                Status
                            </Label>
                            <NativeSelect
                                id="status"
                                value={form.status}
                                onChange={(e) => {
                                    const next = { ...form, status: e.target.value };
                                    setForm(next);
                                    applyFilters(next);
                                }}
                            >
                                <option value="">Semua status</option>
                                <option value="aktif">Aktif</option>
                                <option value="nonaktif">Nonaktif</option>
                            </NativeSelect>
                        </div>
                    </form>
                </div>

                {rows.data.length === 0 ? (
                    <div className="px-6 py-12 text-center">
                        <p className="text-title-md text-on-surface">
                            {hasFilters ? 'Tidak ada data yang cocok' : `Belum ada ${jenis.label.toLowerCase()}`}
                        </p>
                        <p className="text-body-md text-on-surface-variant mt-1">
                            {hasFilters
                                ? 'Ubah kata kunci atau filter pencarian.'
                                : canManage
                                  ? `Tambahkan ${jenis.label.toLowerCase()} pertama.`
                                  : ''}
                        </p>
                    </div>
                ) : (
                    <>
                        <div className="hidden overflow-x-auto md:block">
                            <table className="w-full text-left">
                                <thead className="bg-surface-container-low">
                                    <tr className="text-label-md text-on-surface-variant">
                                        <th scope="col" className="px-4 py-3">
                                            Nama
                                        </th>
                                        <th scope="col" className="px-4 py-3">
                                            Kode
                                        </th>
                                        {showTracking && (
                                            <th scope="col" className="px-4 py-3">
                                                Pelacakan
                                            </th>
                                        )}
                                        {showDocuments && (
                                            <th scope="col" className="px-4 py-3">
                                                Dokumen wajib
                                            </th>
                                        )}
                                        <th scope="col" className="px-4 py-3">
                                            Status
                                        </th>
                                        {canManage && (
                                            <th scope="col" className="px-4 py-3">
                                                <span className="sr-only">Aksi</span>
                                            </th>
                                        )}
                                    </tr>
                                </thead>
                                <tbody className="divide-outline-variant/60 divide-y">
                                    {rows.data.map((row) => (
                                        <tr key={row.id} className="text-body-md">
                                            <td className="text-title-sm text-on-surface px-4 py-3">{row.name}</td>
                                            <td className="text-mono-md text-on-surface-variant px-4 py-3 font-mono">{row.code}</td>
                                            {showTracking && (
                                                <td className="px-4 py-3">
                                                    <TrackingInfo template={row.tracking_url_template} />
                                                </td>
                                            )}
                                            {showDocuments && (
                                                <td className="px-4 py-3">
                                                    <DocumentList values={row.required_document_categories ?? []} label={docLabel} />
                                                </td>
                                            )}
                                            <td className="px-4 py-3">
                                                <StatusBadge active={row.is_active} />
                                            </td>
                                            {canManage && (
                                                <td className="px-4 py-3">
                                                    <RowActions row={row} onEdit={openForm} onToggle={setToggling} />
                                                </td>
                                            )}
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <ul className="divide-outline-variant/60 divide-y md:hidden">
                            {rows.data.map((row) => (
                                <li key={row.id} className="flex flex-col gap-2 p-4">
                                    <div className="flex items-start justify-between gap-3">
                                        <div className="min-w-0">
                                            <p className="text-title-sm text-on-surface">{row.name}</p>
                                            <p className="text-mono-md text-on-surface-variant font-mono">{row.code}</p>
                                        </div>
                                        <StatusBadge active={row.is_active} />
                                    </div>
                                    {showTracking && <TrackingInfo template={row.tracking_url_template} />}
                                    {showDocuments && <DocumentList values={row.required_document_categories ?? []} label={docLabel} />}
                                    {canManage && <RowActions row={row} onEdit={openForm} onToggle={setToggling} />}
                                </li>
                            ))}
                        </ul>
                    </>
                )}

                <div className="border-outline-variant border-t p-4">
                    <Pagination meta={rows} />
                </div>
            </section>

            {canManage && (
                <>
                    <MasterDataFormDialog
                        jenis={jenis}
                        row={editing}
                        open={formOpen}
                        onOpenChange={setFormOpen}
                        documentCategories={documentCategories}
                    />
                    <ConfirmDialog
                        open={toggling !== null}
                        onOpenChange={(open) => !open && !processing && setToggling(null)}
                        processing={processing}
                        destructive={toggling?.is_active}
                        title={toggling?.is_active ? `Nonaktifkan ${jenis.label.toLowerCase()}?` : `Aktifkan ${jenis.label.toLowerCase()}?`}
                        description={
                            toggling?.is_active ? (
                                <>
                                    <strong>{toggling.name}</strong> tidak akan muncul lagi sebagai pilihan di form. Data lama yang memakainya tetap
                                    tersimpan.
                                </>
                            ) : (
                                <>
                                    <strong>{toggling?.name}</strong> akan muncul kembali sebagai pilihan di form.
                                </>
                            )
                        }
                        confirmLabel={toggling?.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                        onConfirm={confirmToggle}
                    />
                </>
            )}
        </InternalLayout>
    );
}

function StatusBadge({ active }: { active: boolean }) {
    return active ? <Badge variant="success">Aktif</Badge> : <Badge variant="neutral">Nonaktif</Badge>;
}

function TrackingInfo({ template }: { template?: string | null }) {
    return template ? (
        <span className="text-body-sm text-on-surface-variant block max-w-xs truncate font-mono" title={template}>
            {template}
        </span>
    ) : (
        <span className="text-body-sm text-on-surface-variant">Belum diatur</span>
    );
}

function DocumentList({ values, label }: { values: string[]; label: (value: string) => string }) {
    if (values.length === 0) return <span className="text-body-sm text-on-surface-variant">Tidak ada</span>;

    return (
        <div className="flex flex-wrap gap-1">
            {values.map((value) => (
                <Badge key={value} variant="primary">
                    {label(value)}
                </Badge>
            ))}
        </div>
    );
}

function RowActions({ row, onEdit, onToggle }: { row: MasterDataRow; onEdit: (row: MasterDataRow) => void; onToggle: (row: MasterDataRow) => void }) {
    return (
        <div className="flex justify-end gap-1">
            <Button variant="ghost" size="sm" onClick={() => onEdit(row)} aria-label={`Ubah ${row.name}`}>
                <Pencil />
                Ubah
            </Button>
            <Button
                variant="ghost"
                size="sm"
                onClick={() => onToggle(row)}
                className={row.is_active ? 'text-error hover:text-error' : undefined}
                aria-label={`${row.is_active ? 'Nonaktifkan' : 'Aktifkan'} ${row.name}`}
            >
                <Power />
                {row.is_active ? 'Nonaktifkan' : 'Aktifkan'}
            </Button>
        </div>
    );
}
