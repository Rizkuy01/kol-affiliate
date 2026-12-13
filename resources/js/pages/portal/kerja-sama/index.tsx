import CollaborationCard from '@/components/portal/collaboration-card';
import { PortalEmpty, PortalSection } from '@/components/portal/portal-ui';
import PortalLayout from '@/layouts/portal-layout';
import { type PortalCollaboration } from '@/types/portal';
import { Head } from '@inertiajs/react';
import { HandshakeIcon } from '@phosphor-icons/react';

/** Daftar kerja sama talent (FR-PTL-03): aktif di atas, selesai/dibatalkan di bawah. */
export default function PortalCollaborations({ collaborations }: { collaborations: PortalCollaboration[] }) {
    const active = collaborations.filter((c) => c.is_active);
    const past = collaborations.filter((c) => !c.is_active);

    return (
        <PortalLayout title="Kerja sama" heading>
            <Head title="Kerja sama" />

            {collaborations.length === 0 ? (
                <PortalEmpty
                    icon={HandshakeIcon}
                    title="Belum ada kerja sama"
                    text="Kerja sama yang sudah disepakati dengan tim akan tampil di sini."
                />
            ) : (
                <>
                    {active.length > 0 && (
                        <PortalSection title={`Berjalan (${active.length})`}>
                            <div className="flex flex-col gap-3">
                                {active.map((collaboration) => (
                                    <CollaborationCard key={collaboration.ulid} collaboration={collaboration} />
                                ))}
                            </div>
                        </PortalSection>
                    )}
                    {past.length > 0 && (
                        <PortalSection title={`Selesai & dibatalkan (${past.length})`}>
                            <div className="flex flex-col gap-3">
                                {past.map((collaboration) => (
                                    <CollaborationCard key={collaboration.ulid} collaboration={collaboration} />
                                ))}
                            </div>
                        </PortalSection>
                    )}
                </>
            )}
        </PortalLayout>
    );
}
