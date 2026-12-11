<?php

namespace App\Domain\Export\Sheets;

use App\Domain\Export\ExportColumn;
use App\Domain\Export\ExportSheet;
use App\Domain\Talent\Models\Talent;
use App\Domain\Talent\Models\TalentSocialAccount;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** Kolom export daftar talent; NPWP & rekening hanya untuk `talents.view_sensitive` (FR-DAT-04). */
final class TalentSheet
{
    /**
     * @param  Builder<Talent>  $query  Sudah terfilter dan terurut.
     * @param  array<string, string>  $filters
     */
    public static function make(Builder $query, array $filters, User $user): ExportSheet
    {
        $sensitive = $user->can('talents.view_sensitive');

        return new ExportSheet(
            'Daftar talent',
            [
                ExportColumn::text('name', 'Nama', 26),
                ExportColumn::text('type', 'Tipe', 14),
                ExportColumn::text('status', 'Status', 11),
                ExportColumn::text('email', 'Email', 28),
                ExportColumn::text('phone', 'No. HP', 16),
                ExportColumn::text('niches', 'Niche', 24),
                ExportColumn::text('socials', 'Akun media sosial', 40),
                ExportColumn::number('followers', 'Total pengikut', 14),
                ExportColumn::text('city', 'Kota', 18),
                ExportColumn::text('province', 'Provinsi', 18),
                ExportColumn::text('portal', 'Status portal', 20),
                ExportColumn::number('collaborations', 'Kerja sama', 11),
                ...($sensitive ? [
                    ExportColumn::text('npwp', 'NPWP', 22),
                    ExportColumn::text('bank_name', 'Bank', 14),
                    ExportColumn::text('bank_account_number', 'No. rekening', 20),
                    ExportColumn::text('bank_account_holder', 'Atas nama rekening', 24),
                ] : []),
                ExportColumn::datetime('created_at', 'Didaftarkan'),
            ],
            $query->with(['niches:id,name', 'socialAccounts.platform:id,name', 'addresses', 'user:id,is_active', 'latestInvitation'])
                ->withCount('collaborations'),
            function (Talent $t) use ($sensitive) {
                $address = $t->addresses->first();

                return [
                    'name' => $t->name,
                    'type' => $t->type()?->label(),
                    'status' => $t->status->label(),
                    'email' => $t->email,
                    'phone' => $t->phone,
                    'niches' => $t->niches->pluck('name')->join(', '),
                    'socials' => $t->socialAccounts->map(fn (TalentSocialAccount $s) => trim(($s->platform?->name ?? '').' '.$s->username))->join('; '),
                    'followers' => $t->socialAccounts->sum('followers') ?: null,
                    'city' => $address?->city,
                    'province' => $address?->province,
                    'portal' => $t->portalStatus()->label(),
                    'collaborations' => $t->collaborations_count,
                    ...($sensitive ? [
                        'npwp' => $t->npwp,
                        'bank_name' => $t->bank_name,
                        'bank_account_number' => $t->bank_account_number,
                        'bank_account_holder' => $t->bank_account_holder,
                    ] : []),
                    'created_at' => $t->created_at,
                ];
            },
            $filters,
        );
    }
}
