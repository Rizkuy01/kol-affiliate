import { PublishedGallery } from '@/components/internal/content/content-preview';
import DeliverableFormDialog from '@/components/internal/content/deliverable-form-dialog';
import DeliverableTable from '@/components/internal/content/deliverable-table';
import SectionCard from '@/components/section-card';
import { Button } from '@/components/ui/button';
import { type Collaboration } from '@/types/collaboration';
import { type DeliverableFormOptions, type DeliverableSummary } from '@/types/content';
import { Plus, Video } from 'lucide-react';
import { useState } from 'react';

type Props = {
    collaboration: Collaboration;
    deliverables: DeliverableSummary[];
    formOptions: DeliverableFormOptions | null;
    canCreate: boolean;
};

/** Tab Konten pada detail kerja sama (FR-CNT-01): deliverable yang wajib dibuat talent. */
export default function DeliverablesTab({ collaboration, deliverables, formOptions, canCreate }: Props) {
    const [creating, setCreating] = useState(false);

    const active = deliverables.filter((d) => d.status.value !== 'cancelled');
    const published = active.filter((d) => d.status.value === 'published').length;
    const status = collaboration.status.value;
    const blockedReason =
        status === 'draft'
            ? 'Konten beserta brief dan deadline-nya dapat ditambahkan setelah kerja sama Disepakati. Klik Tandai disepakati di atas, lalu tombol Tambah konten muncul di sini.'
            : status === 'on_hold'
              ? 'Kerja sama sedang ditunda; konten baru tidak dapat ditambahkan.'
              : null;

    return (
        <SectionCard
            title="Konten"
            icon={Video}
            tone="violet"
            description={
                active.length > 0
                    ? `${published} dari ${active.length} konten sudah tayang. Konten wajib disetujui sebelum tayang.`
                    : 'Konten yang wajib dibuat talent, lengkap dengan brief dan deadline.'
            }
            action={
                canCreate && formOptions ? (
                    <Button size="sm" onClick={() => setCreating(true)}>
                        <Plus />
                        Tambah konten
                    </Button>
                ) : undefined
            }
        >
            {deliverables.length === 0 ? (
                blockedReason ? (
                    <p className="text-body-md text-on-surface-variant">{blockedReason}</p>
                ) : (
                    <div className="border-outline-variant text-body-md text-on-surface-variant rounded-xl border border-dashed px-4 py-8 text-center">
                        Belum ada konten untuk kerja sama ini.
                    </div>
                )
            ) : (
                <div className="flex flex-col gap-6">
                    <DeliverableTable deliverables={deliverables} />
                    <PublishedGallery deliverables={deliverables} />
                </div>
            )}

            {formOptions && (
                <DeliverableFormDialog
                    open={creating}
                    onClose={() => setCreating(false)}
                    options={formOptions}
                    collaborationUlid={collaboration.ulid}
                />
            )}
        </SectionCard>
    );
}
