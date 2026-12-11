<?php

namespace App\Domain\Report\Reports;

use App\Domain\Export\ExportColumn;
use App\Domain\Export\ExportSheet;
use App\Domain\Report\Report;
use App\Domain\Shared\Support\PerPage;
use App\Domain\Talent\Enums\PortalAccountStatus;
use App\Domain\Talent\Models\Talent;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

/**
 * RPT-07 Aktivasi portal talent: jumlah talent per status akun portal
 * (belum diundang, diundang, kedaluwarsa, aktif, nonaktif) dan daftarnya.
 * Tidak memakai filter periode/campaign/PIC.
 */
class PortalReport extends Report
{
    /** @var Collection<int, Talent>|null */
    private ?Collection $talents = null;

    public function title(): string
    {
        return 'Aktivasi portal talent';
    }

    public function supportedFilters(): array
    {
        return [];
    }

    public static function rules(): array
    {
        return ['status' => ['nullable', Rule::enum(PortalAccountStatus::class)]];
    }

    public function data(): array
    {
        $all = $this->talents();
        $byStatus = $all->countBy(fn (Talent $t) => $t->portalStatus()->value);
        $invited = $all->count() - (int) ($byStatus[PortalAccountStatus::NotInvited->value] ?? 0);
        $activated = (int) ($byStatus[PortalAccountStatus::Active->value] ?? 0) + (int) ($byStatus[PortalAccountStatus::Inactive->value] ?? 0);

        $rows = $this->filtered();
        $page = LengthAwarePaginator::resolveCurrentPage();
        $perPage = PerPage::from(request());
        $paginator = new LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values()->map(fn (Talent $t) => $this->row($t)),
            $rows->count(),
            $perPage,
            $page,
            ['path' => LengthAwarePaginator::resolveCurrentPath()],
        );
        $paginator->withQueryString();

        return [
            'stats' => [
                'total' => $all->count(),
                'invited' => $invited,
                'activated' => $activated,
                'activation_rate' => self::ratio($activated, $invited),
            ],
            'statuses' => array_map(fn (PortalAccountStatus $s) => [
                'value' => $s->value,
                'label' => $s->label(),
                'count' => (int) ($byStatus[$s->value] ?? 0),
            ], PortalAccountStatus::cases()),
            'status' => $this->status()?->value ?? '',
            'rows' => $paginator,
        ];
    }

    public function export(): ExportSheet
    {
        return new ExportSheet(
            $this->title(),
            [
                ExportColumn::text('name', 'Talent', 26),
                ExportColumn::text('email', 'Email', 28),
                ExportColumn::text('phone', 'No. HP', 16),
                ExportColumn::text('type', 'Tipe', 14),
                ExportColumn::text('talent_status', 'Status talent', 12),
                ExportColumn::text('portal_status', 'Status portal', 20),
                ExportColumn::datetime('invited_at', 'Undangan dikirim'),
                ExportColumn::datetime('expires_at', 'Undangan berlaku sampai'),
                ExportColumn::datetime('activated_at', 'Akun diaktifkan'),
                ExportColumn::datetime('last_login_at', 'Login terakhir'),
            ],
            $this->filtered()->values(),
            fn (Talent $t) => [
                'name' => $t->name,
                'email' => $t->email,
                'phone' => $t->phone,
                'type' => $t->type()?->label(),
                'talent_status' => $t->status->label(),
                'portal_status' => $t->portalStatus()->label(),
                'invited_at' => $t->latestInvitation?->created_at,
                'expires_at' => $t->latestInvitation && ! $t->user ? $t->latestInvitation->expires_at : null,
                'activated_at' => $t->user?->created_at,
                'last_login_at' => $t->user?->last_login_at,
            ],
            array_filter(['Status portal' => $this->status()?->label()]),
        );
    }

    private function status(): ?PortalAccountStatus
    {
        return PortalAccountStatus::tryFrom((string) ($this->input['status'] ?? ''));
    }

    /**
     * @return Collection<int, Talent>
     */
    private function talents(): Collection
    {
        return $this->talents ??= Talent::query()
            ->with(['user:id,is_active,created_at,last_login_at', 'latestInvitation'])
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, Talent>
     */
    private function filtered(): Collection
    {
        $status = $this->status();

        return $status ? $this->talents()->filter(fn (Talent $t) => $t->portalStatus() === $status) : $this->talents();
    }

    /**
     * @return array<string, mixed>
     */
    private function row(Talent $t): array
    {
        $status = $t->portalStatus();

        return [
            'ulid' => $t->ulid,
            'name' => $t->name,
            'email' => $t->email,
            'type' => $t->type()?->label(),
            'portal_status' => $status->value,
            'portal_label' => $status->label(),
            'portal_badge' => $status->badge(),
            'invited_at' => $t->latestInvitation?->created_at?->toIso8601String(),
            'expires_at' => $t->latestInvitation && ! $t->user ? $t->latestInvitation->expires_at?->toIso8601String() : null,
            'activated_at' => $t->user?->created_at?->toIso8601String(),
            'last_login_at' => $t->user?->last_login_at?->toIso8601String(),
        ];
    }
}
