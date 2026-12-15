import ConfirmDialog from '@/components/confirm-dialog';
import InitialsAvatar from '@/components/initials-avatar';
import ActivityTimeline from '@/components/internal/activity-timeline';
import CollaborationList from '@/components/internal/collaboration/collaboration-list';
import TalentContentTab from '@/components/internal/content/talent-content-tab';
import AnonymizeTalentCard from '@/components/internal/talent/anonymize-talent-card';
import SensitiveDataDialog from '@/components/internal/talent/sensitive-data-dialog';
import SectionCard from '@/components/section-card';
import SegmentedTabs from '@/components/segmented-tabs';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import InternalLayout from '@/layouts/internal-layout';
import { formatDate, formatDateTime, formatFileSize, formatNumber, formatPhone } from '@/lib/format';
import { type ActivityEntry } from '@/types';
import { type Collaboration } from '@/types/collaboration';
import { type DeliverableCounts, type DeliverableSummary } from '@/types/content';
import { type TalentDetail, type TalentDocument, type TalentSensitive } from '@/types/talent';
import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowSquareOutIcon,
    CalendarDotsIcon,
    DotsThreeIcon,
    EnvelopeIcon,
    EyeIcon,
    EyeSlashIcon,
    FileTextIcon,
    LockKeyIcon,
    PaperPlaneTiltIcon,
    PencilSimpleIcon,
    PhoneIcon,
    PlusIcon,
    PowerIcon,
    StarIcon,
    TagIcon,
    TrashIcon,
    UserMinusIcon,
    type Icon,
} from '@phosphor-icons/react';
import { useState, type ReactNode } from 'react';

interface Props {
    talent: TalentDetail;
    /** Null jika pengguna tidak memiliki `talents.view_sensitive`. */
    sensitive: TalentSensitive | null;
    activities: ActivityEntry[] | null;
    /** Null jika pengguna tidak dapat melihat kerja sama. */
    collaborations: Collaboration[] | null;
    canCreateCollaboration: boolean;
    /** Null jika pengguna tidak dapat melihat konten. */
    deliverables: DeliverableSummary[] | null;
    deliverableCounts: DeliverableCounts | null;
    can: { update: boolean; delete: boolean; updateSensitive: boolean; managePortalAccount: boolean; anonymize: boolean };
    /** Alasan anonimisasi belum boleh dijalankan (A1), null bila boleh. */
    anonymizeBlocker: string | null;
    /** Masa berlaku tautan undangan portal, dari Pengaturan → Sistem. */
    invitationValidHours: number;
}

type PendingAction = 'delete' | 'invite' | 'toggle-portal' | null;

type Tab = 'profil' | 'kerja-sama' | 'konten' | 'riwayat';
const TAB_VALUES: Tab[] = ['profil', 'kerja-sama', 'konten', 'riwayat'];

export default function TalentShow({
    talent,
    sensitive,
    activities,
    collaborations,
    canCreateCollaboration,
    deliverables,
    deliverableCounts,
    can,
    anonymizeBlocker,
    invitationValidHours,
}: Props) {
    // ?tab=konten dsb. membuka tab tertentu.
    const [tab, setTab] = useState<Tab>(() => {
        const requested = typeof window === 'undefined' ? null : new URLSearchParams(window.location.search).get('tab');
        return requested && TAB_VALUES.includes(requested as Tab) ? (requested as Tab) : 'profil';
    });
    // Konten yang masih menunggu talent (belum mulai, dikerjakan, revisi) ditandai di label tab.
    const awaitingContent = deliverableCounts
        ? deliverableCounts.not_started + deliverableCounts.in_progress + deliverableCounts.revision_required
        : 0;
    const tabs: { value: Tab; label: string }[] = [
        { value: 'profil', label: 'Profil' },
        ...(collaborations ? [{ value: 'kerja-sama' as Tab, label: `Kerja sama${collaborations.length ? ` (${collaborations.length})` : ''}` }] : []),
        ...(deliverables
            ? [
                  {
                      value: 'konten' as Tab,
                      label: `Konten${deliverables.length ? ` (${deliverables.length})` : ''}${awaitingContent ? ` · ${awaitingContent} belum selesai` : ''}`,
                  },
              ]
            : []),
        ...(activities ? [{ value: 'riwayat' as Tab, label: 'Riwayat' }] : []),
    ];
    const [pending, setPending] = useState<PendingAction>(null);
    const [processing, setProcessing] = useState(false);
    const [sensitiveOpen, setSensitiveOpen] = useState(false);

    const runPending = () => {
        const options = {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => {
                setProcessing(false);
                setPending(null);
            },
        };

        if (pending === 'delete') router.delete(route('internal.talent.destroy', talent.ulid), options);
        if (pending === 'invite') router.post(route('internal.talent.undangan', talent.ulid), {}, options);
        if (pending === 'toggle-portal') router.patch(route('internal.talent.akun-portal.status', talent.ulid), {}, options);
    };

    const portalActive = talent.portal.user?.is_active ?? false;
    const resend = talent.portal.status === 'invited' || talent.portal.status === 'expired';

    return (
        <InternalLayout breadcrumbs={[{ title: 'Talent', href: route('internal.talent.index') }, { title: talent.name }]}>
            <Head title={talent.name} />

            {talent.anonymized && (
                <div className="bg-surface-container text-on-surface flex items-start gap-3 rounded-xl px-4 py-3" role="status">
                    <UserMinusIcon className="text-on-surface-variant mt-0.5 size-5 shrink-0" aria-hidden="true" />
                    <p className="text-body-md">
                        Talent ini dianonimkan pada {formatDateTime(talent.anonymized.at)}
                        {talent.anonymized.by && <> oleh {talent.anonymized.by}</>}. Data pribadinya sudah dihapus permanen dan tidak dapat diubah
                        lagi.
                    </p>
                </div>
            )}

            <section className="panel overflow-hidden">
                <div className="flex flex-col gap-5 p-5 md:p-6">
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div className="flex min-w-0 items-start gap-4">
                            <InitialsAvatar name={talent.name} size="lg" className="size-16 text-[20px]" />
                            <div className="min-w-0 pt-1">
                                <h1 className="text-headline-md md:text-headline-lg text-on-surface truncate">{talent.name}</h1>
                                <div className="mt-1.5 flex flex-wrap gap-1.5">
                                    <Badge variant={talent.status.badge} dot>
                                        {talent.status.label}
                                    </Badge>
                                    {talent.type_label && <Badge variant="secondary">{talent.type_label}</Badge>}
                                </div>
                            </div>
                        </div>

                        {(can.update || can.delete) && (
                            <div className="flex shrink-0 gap-2 sm:pt-4">
                                {can.update && (
                                    <Button asChild>
                                        <Link href={route('internal.talent.edit', talent.ulid)}>
                                            <PencilSimpleIcon />
                                            Ubah
                                        </Link>
                                    </Button>
                                )}
                                {can.delete && (
                                    <DropdownMenu>
                                        <DropdownMenuTrigger asChild>
                                            <Button variant="outline" size="icon" aria-label="Aksi lainnya">
                                                <DotsThreeIcon />
                                            </Button>
                                        </DropdownMenuTrigger>
                                        <DropdownMenuContent align="end">
                                            <DropdownMenuItem
                                                className="text-error focus:text-error cursor-pointer"
                                                onSelect={() => setPending('delete')}
                                            >
                                                <TrashIcon className="mr-2 size-4" />
                                                Hapus talent
                                            </DropdownMenuItem>
                                        </DropdownMenuContent>
                                    </DropdownMenu>
                                )}
                            </div>
                        )}
                    </div>

                    <dl className="border-outline-variant grid gap-4 border-t pt-5 sm:grid-cols-2 xl:grid-cols-4">
                        <Fact icon={EnvelopeIcon} label="Email">
                            {talent.email ?? '—'}
                        </Fact>
                        <Fact icon={PhoneIcon} label="Telepon">
                            <span className="tabular">{formatPhone(talent.phone)}</span>
                        </Fact>
                        <Fact icon={TagIcon} label="Niche">
                            {talent.niches.length === 0 ? (
                                '—'
                            ) : (
                                <span className="flex flex-wrap gap-1">
                                    {talent.niches.map((n) => (
                                        <Badge key={n.id} variant="neutral">
                                            {n.name}
                                        </Badge>
                                    ))}
                                </span>
                            )}
                        </Fact>
                        <Fact icon={CalendarDotsIcon} label="Terdaftar">
                            {formatDate(talent.created_at)}
                        </Fact>
                    </dl>

                    {talent.internal_notes && (
                        <div className="bg-warning-container/60 border-warning-container rounded-xl border px-4 py-3">
                            <p className="text-label-md text-on-warning-container flex items-center gap-1.5">
                                <LockKeyIcon className="size-3.5" aria-hidden="true" />
                                Catatan internal
                            </p>
                            <p className="text-body-md text-on-surface mt-1 whitespace-pre-line">{talent.internal_notes}</p>
                        </div>
                    )}
                </div>
            </section>

            <SegmentedTabs label="Bagian talent" options={tabs} value={tab} onChange={(v) => setTab(v as Tab)} className="self-start" />

            {tab === 'profil' && (
                <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_360px]">
                    <div className="flex min-w-0 flex-col gap-6">
                        <SectionCard title="Akun sosial media">
                            {talent.social_accounts.length === 0 ? (
                                <Empty>Belum ada akun sosial media.</Empty>
                            ) : (
                                <ul className="flex flex-col gap-2">
                                    {talent.social_accounts.map((account) => (
                                        <li
                                            key={account.id}
                                            className="bg-surface-container-low/70 hover:bg-surface-container-low flex items-center justify-between gap-3 rounded-xl px-3 py-2.5 transition-colors"
                                        >
                                            <div className="flex min-w-0 items-center gap-3">
                                                <span
                                                    className="bg-surface-container text-on-surface-variant text-label-lg inline-flex size-9 shrink-0 items-center justify-center rounded-lg font-semibold"
                                                    aria-hidden="true"
                                                >
                                                    {(account.platform_name ?? '?').charAt(0).toUpperCase()}
                                                </span>
                                                <div className="min-w-0">
                                                    <p className="text-title-sm text-on-surface">{account.platform_name ?? 'Platform'}</p>
                                                    <p className="text-body-md text-on-surface-variant truncate">@{account.username}</p>
                                                </div>
                                            </div>
                                            <div className="flex shrink-0 items-center gap-3">
                                                {account.followers !== null && (
                                                    <span className="bg-surface-container-lowest text-label-md text-on-surface-variant tabular rounded-full px-2.5 py-1 shadow-xs">
                                                        {formatNumber(account.followers)} followers
                                                    </span>
                                                )}
                                                {account.url && (
                                                    <Button variant="ghost" size="icon-sm" asChild>
                                                        <a
                                                            href={account.url}
                                                            target="_blank"
                                                            rel="noopener noreferrer"
                                                            aria-label={`Buka profil ${account.platform_name} @${account.username}`}
                                                        >
                                                            <ArrowSquareOutIcon />
                                                        </a>
                                                    </Button>
                                                )}
                                            </div>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </SectionCard>

                        <SectionCard title="Alamat pengiriman">
                            {talent.addresses.length === 0 ? (
                                <Empty>Belum ada alamat.</Empty>
                            ) : (
                                <ul className="grid gap-4 sm:grid-cols-2">
                                    {talent.addresses.map((address) => (
                                        <li
                                            key={address.id}
                                            className="border-outline-variant hover:border-outline-input rounded-xl border p-4 transition-colors"
                                        >
                                            <p className="text-title-sm text-on-surface flex items-center gap-2">
                                                {address.label}
                                                {address.is_primary && (
                                                    <Badge variant="primary">
                                                        <StarIcon className="size-3" aria-hidden="true" />
                                                        Utama
                                                    </Badge>
                                                )}
                                            </p>
                                            <p className="text-body-md text-on-surface mt-2">
                                                {address.recipient_name} · <span className="tabular">{formatPhone(address.phone)}</span>
                                            </p>
                                            <p className="text-body-md text-on-surface-variant mt-1">
                                                {address.address_line}, {address.city}, {address.province}
                                                {address.postal_code ? ` ${address.postal_code}` : ''}
                                            </p>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </SectionCard>
                    </div>

                    <div className="flex flex-col gap-6">
                        <SectionCard title="Akun portal">
                            <div className="flex flex-col gap-4">
                                <div>
                                    <Badge variant={talent.portal.badge} dot>
                                        {talent.portal.label}
                                    </Badge>
                                </div>

                                {talent.portal.user && (
                                    <dl className="flex flex-col gap-3">
                                        <Item label="Email login">{talent.portal.user.email}</Item>
                                        <Item label="Login terakhir">{formatDateTime(talent.portal.user.last_login_at)}</Item>
                                        <Item label="Persetujuan privasi">{formatDateTime(talent.portal.user.privacy_accepted_at)}</Item>
                                    </dl>
                                )}

                                {talent.portal.invitation && (
                                    <dl className="flex flex-col gap-3">
                                        <Item label="Dikirim ke">{talent.portal.invitation.email}</Item>
                                        <Item label="Dikirim">
                                            {formatDateTime(talent.portal.invitation.sent_at)}
                                            {talent.portal.invitation.sent_by && <> oleh {talent.portal.invitation.sent_by}</>}
                                        </Item>
                                        <Item label={talent.portal.status === 'expired' ? 'Kedaluwarsa' : 'Berlaku sampai'}>
                                            {formatDateTime(talent.portal.invitation.expires_at)}
                                        </Item>
                                    </dl>
                                )}

                                {talent.portal.status === 'not_invited' && (
                                    <p className="text-body-md text-on-surface-variant">
                                        {talent.email
                                            ? 'Undang talent agar dapat memantau kerja sama, pengiriman, konten, dan pembayaran di portal.'
                                            : 'Isi email talent terlebih dahulu untuk mengirim undangan.'}
                                    </p>
                                )}

                                {can.managePortalAccount && (
                                    <div className="flex flex-wrap gap-2">
                                        {!talent.portal.user && (
                                            <Button
                                                variant={resend ? 'outline' : 'default'}
                                                disabled={!talent.email}
                                                onClick={() => setPending('invite')}
                                            >
                                                <PaperPlaneTiltIcon />
                                                {resend ? 'Kirim ulang undangan' : 'Undang ke portal'}
                                            </Button>
                                        )}
                                        {talent.portal.user && (
                                            <Button
                                                variant="outline"
                                                className={portalActive ? 'text-error hover:text-error' : undefined}
                                                onClick={() => setPending('toggle-portal')}
                                            >
                                                <PowerIcon />
                                                {portalActive ? 'Nonaktifkan akun' : 'Aktifkan kembali'}
                                            </Button>
                                        )}
                                    </div>
                                )}
                            </div>
                        </SectionCard>

                        {sensitive && <SensitiveCard sensitive={sensitive} canUpdate={can.updateSensitive} onEdit={() => setSensitiveOpen(true)} />}

                        {can.anonymize && <AnonymizeTalentCard talentUlid={talent.ulid} talentName={talent.name} blocker={anonymizeBlocker} />}
                    </div>
                </div>
            )}

            {tab === 'kerja-sama' && collaborations && (
                <SectionCard
                    title="Kerja sama"
                    action={
                        canCreateCollaboration && (
                            <Button variant="outline" size="sm" asChild>
                                <Link href={route('internal.collaboration.create', { talent: talent.ulid })}>
                                    <PlusIcon />
                                    Buat kerja sama
                                </Link>
                            </Button>
                        )
                    }
                >
                    <CollaborationList collaborations={collaborations} show="campaign" emptyText="Belum ada kerja sama dengan talent ini." />
                </SectionCard>
            )}

            {tab === 'konten' && deliverables && deliverableCounts && <TalentContentTab deliverables={deliverables} counts={deliverableCounts} />}

            {tab === 'riwayat' && activities && (
                <SectionCard title="Riwayat">
                    <ActivityTimeline activities={activities} />
                </SectionCard>
            )}

            {sensitive && can.updateSensitive && (
                <SensitiveDataDialog talentUlid={talent.ulid} sensitive={sensitive} open={sensitiveOpen} onOpenChange={setSensitiveOpen} />
            )}

            <ConfirmDialog
                open={pending !== null}
                onOpenChange={(open) => !open && !processing && setPending(null)}
                processing={processing}
                destructive={pending === 'delete' || (pending === 'toggle-portal' && portalActive)}
                title={
                    pending === 'delete'
                        ? 'Hapus talent?'
                        : pending === 'invite'
                          ? resend
                              ? 'Kirim ulang undangan?'
                              : 'Undang ke portal?'
                          : portalActive
                            ? 'Nonaktifkan akun portal?'
                            : 'Aktifkan kembali akun portal?'
                }
                description={
                    pending === 'delete' ? (
                        <>
                            <strong>{talent.name}</strong> tidak akan tampil lagi di daftar talent. Data dan riwayatnya tetap tersimpan, dan akun
                            portalnya dinonaktifkan.
                        </>
                    ) : pending === 'invite' ? (
                        <>
                            Email undangan dikirim ke <strong>{talent.email}</strong> dan berlaku {invitationValidHours} jam.
                            {resend && ' Tautan undangan sebelumnya tidak dapat dipakai lagi.'}
                        </>
                    ) : portalActive ? (
                        <>Talent tidak akan dapat login ke portal. Seluruh datanya tetap tersimpan.</>
                    ) : (
                        <>Talent akan dapat login ke portal kembali.</>
                    )
                }
                confirmLabel={pending === 'delete' ? 'Hapus' : pending === 'invite' ? 'Kirim undangan' : portalActive ? 'Nonaktifkan' : 'Aktifkan'}
                onConfirm={runPending}
            />
        </InternalLayout>
    );
}

function SensitiveCard({ sensitive, canUpdate, onEdit }: { sensitive: TalentSensitive; canUpdate: boolean; onEdit: () => void }) {
    const [revealed, setRevealed] = useState(false);
    const mask = (value: string | null) => (value ? (revealed ? value : '•••• ' + value.slice(-4)) : '—');

    return (
        <SectionCard
            title="Data sensitif"
            action={
                <Button variant="ghost" size="sm" onClick={() => setRevealed((v) => !v)} aria-pressed={revealed}>
                    {revealed ? <EyeSlashIcon /> : <EyeIcon />}
                    {revealed ? 'Sembunyikan' : 'Tampilkan'}
                </Button>
            }
        >
            <p className="text-body-sm text-on-surface-variant mb-4 flex items-start gap-1.5">
                <LockKeyIcon className="mt-0.5 size-3.5 shrink-0" aria-hidden="true" />
                Hanya terlihat oleh Admin dan Finance.
            </p>
            <dl className="flex flex-col gap-3">
                <Item label="NPWP">
                    <span className="font-mono">{mask(sensitive.npwp)}</span>
                </Item>
                <Item label="Bank">{sensitive.bank_name ?? '—'}</Item>
                <Item label="Nomor rekening">
                    <span className="font-mono">{mask(sensitive.bank_account_number)}</span>
                </Item>
                <Item label="Pemilik rekening">{sensitive.bank_account_holder ? (revealed ? sensitive.bank_account_holder : '••••••') : '—'}</Item>
            </dl>

            <div className="border-outline-variant mt-4 flex flex-col gap-2 border-t pt-4">
                <DocumentLink label="KTP" document={sensitive.documents.ktp} />
                <DocumentLink label="NPWP" document={sensitive.documents.npwp} />
            </div>

            {canUpdate && (
                <Button variant="outline" className="mt-4 w-full" onClick={onEdit}>
                    <PencilSimpleIcon />
                    Ubah data sensitif
                </Button>
            )}
        </SectionCard>
    );
}

function DocumentLink({ label, document }: { label: string; document: TalentDocument | null }) {
    return (
        <div className="flex items-center gap-3">
            <span className="bg-surface-container text-on-surface-variant inline-flex size-9 shrink-0 items-center justify-center rounded-lg">
                <FileTextIcon className="size-4" aria-hidden="true" />
            </span>
            <div className="min-w-0 flex-1">
                <p className="text-label-md text-on-surface">{label}</p>
                {document ? (
                    <a href={document.url} className="text-body-sm text-primary block truncate hover:underline">
                        {document.original_name} ({formatFileSize(document.size_bytes)})
                    </a>
                ) : (
                    <p className="text-body-sm text-on-surface-variant">Belum diunggah</p>
                )}
            </div>
        </div>
    );
}

function Fact({ icon: Icon, label, children }: { icon: Icon; label: string; children: ReactNode }) {
    return (
        <div className="flex min-w-0 items-start gap-3">
            <span
                className="bg-surface-container-low text-on-surface-variant inline-flex size-9 shrink-0 items-center justify-center rounded-lg"
                aria-hidden="true"
            >
                <Icon className="size-4" />
            </span>
            <div className="min-w-0">
                <dt className="text-label-md text-on-surface-variant">{label}</dt>
                <dd className="text-body-md text-on-surface mt-0.5 break-words">{children}</dd>
            </div>
        </div>
    );
}

function Item({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="min-w-0">
            <dt className="text-label-md text-on-surface-variant">{label}</dt>
            <dd className="text-body-md text-on-surface mt-0.5 break-words">{children}</dd>
        </div>
    );
}

function Empty({ children }: { children: ReactNode }) {
    return <p className="text-body-md text-on-surface-variant">{children}</p>;
}
