import DeliverableCard from '@/components/portal/deliverable-card';
import { PortalEmpty } from '@/components/portal/portal-ui';
import PortalLayout from '@/layouts/portal-layout';
import { cn } from '@/lib/utils';
import { type PortalDeliverable, type PortalDeliverableGroup } from '@/types/portal';
import { Head } from '@inertiajs/react';
import { VideoCameraIcon } from '@phosphor-icons/react';
import { useState } from 'react';

const GROUPS: { value: PortalDeliverableGroup; label: string; empty: string }[] = [
    { value: 'todo', label: 'Perlu dikerjakan', empty: 'Tidak ada konten yang perlu dikerjakan saat ini.' },
    { value: 'waiting', label: 'Menunggu verifikasi', empty: 'Tidak ada kiriman yang sedang ditinjau tim.' },
    { value: 'done', label: 'Selesai', empty: 'Konten yang sudah tayang akan tampil di sini.' },
];

/** Konten talent (FR-PTL-06): tiga kelompok, deadline terdekat lebih dulu. */
export default function PortalDeliverables({ deliverables }: { deliverables: PortalDeliverable[] }) {
    const counts = Object.fromEntries(GROUPS.map((g) => [g.value, deliverables.filter((d) => d.group === g.value).length])) as Record<
        PortalDeliverableGroup,
        number
    >;
    const [group, setGroup] = useState<PortalDeliverableGroup>(() => (counts.todo === 0 && counts.waiting > 0 ? 'waiting' : 'todo'));
    const visible = deliverables.filter((d) => d.group === group);
    const current = GROUPS.find((g) => g.value === group)!;

    return (
        <PortalLayout title="Konten" heading>
            <Head title="Konten" />

            {deliverables.length === 0 ? (
                <PortalEmpty
                    icon={VideoCameraIcon}
                    title="Belum ada konten"
                    text="Konten yang perlu Anda buat akan tampil di sini beserta brief dan deadline-nya."
                />
            ) : (
                <>
                    <div className="bg-surface sticky top-14 z-10 -mx-4 px-4 py-2">
                        <div role="tablist" aria-label="Kelompok konten" className="bg-surface-container grid grid-cols-3 gap-1 rounded-xl p-1">
                            {GROUPS.map((item) => {
                                const active = item.value === group;
                                return (
                                    <button
                                        key={item.value}
                                        type="button"
                                        role="tab"
                                        aria-selected={active}
                                        onClick={() => setGroup(item.value)}
                                        className={cn(
                                            'text-label-md flex min-h-12 flex-col items-center justify-center rounded-lg px-1 leading-tight transition-colors',
                                            active ? 'bg-surface-container-lowest text-on-surface shadow-sm' : 'text-on-surface-variant',
                                        )}
                                    >
                                        <span className="text-title-sm tabular">{counts[item.value]}</span>
                                        <span className="text-center">{item.label}</span>
                                    </button>
                                );
                            })}
                        </div>
                    </div>

                    {visible.length === 0 ? (
                        <p className="panel text-body-md text-on-surface-variant px-4 py-8 text-center">{current.empty}</p>
                    ) : (
                        <div className="flex flex-col gap-3">
                            {visible.map((deliverable) => (
                                <DeliverableCard key={deliverable.ulid} deliverable={deliverable} />
                            ))}
                        </div>
                    )}
                </>
            )}
        </PortalLayout>
    );
}
