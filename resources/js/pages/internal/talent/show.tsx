import ConfirmDialog from '@/components/confirm-dialog';
import ActivityTimeline from '@/components/internal/activity-timeline';
import SensitiveDataDialog from '@/components/internal/talent/sensitive-data-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import InternalLayout from '@/layouts/internal-layout';
import { formatDateTime, formatFileSize, formatNumber, formatPhone, initials } from '@/lib/format';
import { type ActivityEntry } from '@/types';
import { type TalentDetail, type TalentDocument, type TalentSensitive } from '@/types/talent';
import { Head, Link, router } from '@inertiajs/react';
import { Ellipsis, ExternalLink, Eye, EyeOff, FileText, Handshake, LockKeyhole, MapPin, Pencil, Power, Send, Star, Trash2 } from 'lucide-react';
import { useState, type ReactNode } from 'react';

interface Props {
    talent: TalentDetail;
    /** Null jika pengguna tidak memiliki `talents.view_sensitive`. */
    sensitive: TalentSensitive | null;
    activities: ActivityEntry[] | null;
    can: { update: boolean; delete: boolean; updateSensitive: boolean; managePortalAccount: boolean };
}

type PendingAction = 'delete' | 'invite' | 'toggle-portal' | null;

export default function TalentShow({ talent, sensitive, activities, can }: Props) {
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

            <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div className="flex min-w-0 items-center gap-4">
                    <span
                        className="bg-primary-soft text-on-primary-soft text-title-md flex size-14 shrink-0 items-center justify-center rounded-full"
                        aria-hidden="true"
                    >
                        {initials(talent.name)}
                    </span>
                    <div className="min-w-0">
                        <h1 className="text-headline-md md:text-headline-lg text-on-surface truncate">{talent.name}</h1>
                        <div className="mt-1.5 flex flex-wrap gap-1.5">
                            <Badge variant={talent.status.badge}>{talent.status.label}</Badge>
                            {talent.type_label && <Badge variant="secondary">{talent.type_label}</Badge>}
                        </div>
                    </div>
                </div>

                {(can.update || can.delete) && (
                    <div className="flex shrink-0 gap-2">
                        {can.update && (
                            <Button asChild>
                                <Link href={route('internal.talent.edit', talent.ulid)}>
                                    <Pencil />
                                    Ubah
                                </Link>
                            </Button>
                        )}
                        {can.delete && (
                            <DropdownMenu>
                                <DropdownMenuTrigger asChild>
                                    <Button variant="outline" size="icon" aria-label="Aksi lainnya">
                                        <Ellipsis />
                                    </Button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent align="end">
                                    <DropdownMenuItem className="text-error focus:text-error cursor-pointer" onSelect={() => setPending('delete')}>
                                        <Trash2 className="mr-2 size-4" />
                                        Hapus talent
                                    </DropdownMenuItem>
                                </DropdownMenuContent>
                            </DropdownMenu>
                        )}
                    </div>
                )}
            </div>

            <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_360px]">
                <div className="flex min-w-0 flex-col gap-6">
                    <Card title="Profil">
                        <dl className="grid gap-x-6 gap-y-4 sm:grid-cols-2">
                            <Item label="Email">{talent.email ?? '—'}</Item>
                            <Item label="Telepon">
                                <span className="tabular">{formatPhone(talent.phone)}</span>
                            </Item>
                            <Item label="Tipe">{talent.type_label ?? '—'}</Item>
                            <Item label="Niche">{talent.niches.map((n) => n.name).join(', ') || '—'}</Item>
                        </dl>
                        {talent.internal_notes && (
                            <div className="bg-surface-container-low mt-5 rounded-md p-4">
                                <p className="text-label-md text-on-surface-variant flex items-center gap-1.5">
                                    <LockKeyhole className="size-3.5" aria-hidden="true" />
                                    Catatan internal
                                </p>
                                <p className="text-body-md text-on-surface mt-1 whitespace-pre-line">{talent.internal_notes}</p>
                            </div>
                        )}
                    </Card>

                    <Card title="Akun sosial media">
                        {talent.social_accounts.length === 0 ? (
                            <Empty>Belum ada akun sosial media.</Empty>
                        ) : (
                            <ul className="divide-outline-variant/60 -my-3 divide-y">
                                {talent.social_accounts.map((account) => (
                                    <li key={account.id} className="flex items-center justify-between gap-3 py-3">
                                        <div className="min-w-0">
                                            <p className="text-title-sm text-on-surface">{account.platform_name ?? 'Platform'}</p>
                                            <p className="text-body-md text-on-surface-variant truncate">@{account.username}</p>
                                        </div>
                                        <div className="flex shrink-0 items-center gap-3">
                                            {account.followers !== null && (
                                                <span className="text-body-sm text-on-surface-variant tabular">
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
                                                        <ExternalLink />
                                                    </a>
                                                </Button>
                                            )}
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Card>

                    <Card title="Alamat pengiriman">
                        {talent.addresses.length === 0 ? (
                            <Empty>Belum ada alamat.</Empty>
                        ) : (
                            <ul className="grid gap-4 sm:grid-cols-2">
                                {talent.addresses.map((address) => (
                                    <li key={address.id} className="border-outline-variant rounded-md border p-4">
                                        <p className="text-title-sm text-on-surface flex items-center gap-2">
                                            <MapPin className="text-on-surface-variant size-4" aria-hidden="true" />
                                            {address.label}
                                            {address.is_primary && (
                                                <Badge variant="primary">
                                                    <Star className="size-3" aria-hidden="true" />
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
                    </Card>

                    <Card title="Kerja sama">
                        <div className="text-on-surface-variant flex items-center gap-3">
                            <Handshake className="size-5 shrink-0" aria-hidden="true" />
                            <p className="text-body-md">Belum ada kerja sama dengan talent ini.</p>
                        </div>
                    </Card>

                    {activities && (
                        <Card title="Riwayat">
                            <ActivityTimeline activities={activities} />
                        </Card>
                    )}
                </div>

                <div className="flex flex-col gap-6">
                    <Card title="Akun portal">
                        <div className="flex flex-col gap-4">
                            <div>
                                <Badge variant={talent.portal.badge}>{talent.portal.label}</Badge>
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
                                            <Send />
                                            {resend ? 'Kirim ulang undangan' : 'Undang ke portal'}
                                        </Button>
                                    )}
                                    {talent.portal.user && (
                                        <Button
                                            variant="outline"
                                            className={portalActive ? 'text-error hover:text-error' : undefined}
                                            onClick={() => setPending('toggle-portal')}
                                        >
                                            <Power />
                                            {portalActive ? 'Nonaktifkan akun' : 'Aktifkan kembali'}
                                        </Button>
                                    )}
                                </div>
                            )}
                        </div>
                    </Card>

                    {sensitive && <SensitiveCard sensitive={sensitive} canUpdate={can.updateSensitive} onEdit={() => setSensitiveOpen(true)} />}
                </div>
            </div>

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
                            Email undangan dikirim ke <strong>{talent.email}</strong> dan berlaku 72 jam.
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
        <Card
            title="Data sensitif"
            action={
                <Button variant="ghost" size="sm" onClick={() => setRevealed((v) => !v)} aria-pressed={revealed}>
                    {revealed ? <EyeOff /> : <Eye />}
                    {revealed ? 'Sembunyikan' : 'Tampilkan'}
                </Button>
            }
        >
            <p className="text-body-sm text-on-surface-variant mb-4 flex items-start gap-1.5">
                <LockKeyhole className="mt-0.5 size-3.5 shrink-0" aria-hidden="true" />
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
                    <Pencil />
                    Ubah data sensitif
                </Button>
            )}
        </Card>
    );
}

function DocumentLink({ label, document }: { label: string; document: TalentDocument | null }) {
    return (
        <div className="flex items-center gap-3">
            <FileText className="text-on-surface-variant size-5 shrink-0" aria-hidden="true" />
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

function Card({ title, action, children }: { title: string; action?: ReactNode; children: ReactNode }) {
    return (
        <section className="bg-surface-container-lowest border-outline-variant rounded-lg border p-6">
            <div className="mb-4 flex items-center justify-between gap-3">
                <h2 className="font-heading text-headline-sm text-on-surface">{title}</h2>
                {action}
            </div>
            {children}
        </section>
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
