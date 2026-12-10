import { PublishedGallery } from '@/components/internal/content/content-preview';
import DeliverableTable from '@/components/internal/content/deliverable-table';
import SectionCard from '@/components/section-card';
import { cn } from '@/lib/utils';
import { type DeliverableCounts, type DeliverableSummary } from '@/types/content';
import { Video } from 'lucide-react';
import { useMemo, useState } from 'react';

type Props = {
    deliverables: DeliverableSummary[];
    counts: DeliverableCounts;
};

type Group = 'semua' | 'perhatian' | 'review' | 'tayang';

/**
 * Tab Konten pada detail talent: semua konten talent lintas kerja sama, dengan penanda
 * konten yang belum dikerjakan, menunggu review/revisi, dan yang terlambat.
 */
export default function TalentContentTab({ deliverables, counts }: Props) {
    const [group, setGroup] = useState<Group>('semua');

    const awaitingTalent = counts.not_started + counts.in_progress + counts.revision_required;
    const filtered = useMemo(
        () =>
            deliverables.filter((d) => {
                const status = d.status.value;
                // Sama dengan angka di tombolnya: konten yang masih menunggu dikerjakan talent.
                if (group === 'perhatian') return ['not_started', 'in_progress', 'revision_required'].includes(status);
                if (group === 'review') return status === 'in_review';
                if (group === 'tayang') return status === 'published';
                return true;
            }),
        [deliverables, group],
    );

    return (
        <SectionCard
            title="Konten"
            icon={Video}
            tone="violet"
            description={
                counts.active > 0
                    ? `${counts.published} dari ${counts.active} konten sudah tayang di semua kerja sama.`
                    : 'Konten yang dibuat talent ini di semua kerja sama.'
            }
        >
            {deliverables.length === 0 ? (
                <div className="border-outline-variant text-body-md text-on-surface-variant rounded-xl border border-dashed px-4 py-8 text-center">
                    Talent ini belum punya konten. Konten ditambahkan dari tab Konten di detail kerja sama.
                </div>
            ) : (
                <div className="flex flex-col gap-4">
                    <dl className="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-6">
                        <Stat label="Belum mulai" value={counts.not_started} tone={counts.not_started > 0 ? 'neutral' : 'muted'} />
                        <Stat label="Dikerjakan" value={counts.in_progress} tone={counts.in_progress > 0 ? 'violet' : 'muted'} />
                        <Stat label="Menunggu review" value={counts.in_review} tone={counts.in_review > 0 ? 'warning' : 'muted'} />
                        <Stat label="Perlu revisi" value={counts.revision_required} tone={counts.revision_required > 0 ? 'error' : 'muted'} />
                        <Stat label="Terlambat" value={counts.overdue} tone={counts.overdue > 0 ? 'error' : 'muted'} />
                        <Stat label="Tayang" value={counts.published} tone={counts.published > 0 ? 'success' : 'muted'} />
                    </dl>

                    <div role="group" aria-label="Kelompok konten" className="flex flex-wrap gap-2">
                        <Chip active={group === 'semua'} onClick={() => setGroup('semua')}>
                            Semua · {deliverables.length}
                        </Chip>
                        <Chip active={group === 'perhatian'} onClick={() => setGroup('perhatian')}>
                            Belum selesai dikerjakan · {awaitingTalent}
                        </Chip>
                        <Chip active={group === 'review'} onClick={() => setGroup('review')}>
                            Menunggu review · {counts.in_review}
                        </Chip>
                        <Chip active={group === 'tayang'} onClick={() => setGroup('tayang')}>
                            Tayang · {counts.published}
                        </Chip>
                    </div>

                    {filtered.length === 0 ? (
                        <p className="text-body-md text-on-surface-variant">Tidak ada konten di kelompok ini.</p>
                    ) : (
                        <DeliverableTable deliverables={filtered} showCollaboration />
                    )}

                    <PublishedGallery deliverables={deliverables} />
                </div>
            )}
        </SectionCard>
    );
}

const TONES = {
    muted: 'bg-surface-container-low/70 text-on-surface-variant',
    neutral: 'bg-surface-container text-on-surface',
    violet: 'bg-violet-soft text-on-violet-soft',
    warning: 'bg-warning-container text-on-warning-container',
    error: 'bg-error-container text-on-error-container',
    success: 'bg-success-container text-on-success-container',
};

function Stat({ label, value, tone }: { label: string; value: number; tone: keyof typeof TONES }) {
    return (
        <div className={cn('rounded-xl px-3 py-2.5', TONES[tone])}>
            <dt className="text-label-md">{label}</dt>
            <dd className="text-headline-sm tabular">{value}</dd>
        </div>
    );
}

function Chip({ active, onClick, children }: { active: boolean; onClick: () => void; children: React.ReactNode }) {
    return (
        <button
            type="button"
            aria-pressed={active}
            onClick={onClick}
            className={cn(
                'text-label-md focus-visible:ring-ring rounded-full border px-3 py-1.5 transition-colors focus-visible:ring-2 focus-visible:outline-none',
                active
                    ? 'border-primary bg-primary text-primary-foreground'
                    : 'border-outline-variant text-on-surface hover:bg-surface-container-low',
            )}
        >
            {children}
        </button>
    );
}
