<?php

namespace App\Domain\Talent\Support;

use App\Domain\MasterData\Models\Platform;
use App\Domain\Shared\Support\PhoneNumber;
use App\Domain\Shared\Support\SocialUsername;
use App\Domain\Talent\Models\Talent;
use App\Domain\Talent\Models\TalentSocialAccount;
use Illuminate\Support\Str;

/**
 * FR-TAL-04: mencari talent lain dengan email, telepon, atau platform+username
 * yang sama. Hasilnya hanya peringatan; penyimpanan tidak diblokir.
 */
class DuplicateTalentFinder
{
    /**
     * @param  list<array{platform_id: int|string, username: string}>  $socialAccounts
     * @return list<array{ulid: string, name: string, reasons: list<string>}>
     */
    public function find(?string $email, ?string $phone, array $socialAccounts, ?int $ignoreId = null): array
    {
        /** @var array<int, array{talent: Talent, reasons: list<string>}> $found */
        $found = [];

        $add = function (Talent $talent, string $reason) use (&$found, $ignoreId): void {
            if ($talent->id === $ignoreId) {
                return;
            }
            $found[$talent->id] ??= ['talent' => $talent, 'reasons' => []];
            $found[$talent->id]['reasons'][] = $reason;
        };

        if (filled($email)) {
            Talent::query()->where('email', Str::lower(trim($email)))->get()
                ->each(fn (Talent $t) => $add($t, 'email sama'));
        }

        if ($normalized = PhoneNumber::normalize($phone)) {
            Talent::query()->where('phone', $normalized)->get()
                ->each(fn (Talent $t) => $add($t, 'telepon sama'));
        }

        $platforms = Platform::query()->pluck('name', 'id');

        foreach ($socialAccounts as $account) {
            $username = SocialUsername::normalize((string) ($account['username'] ?? ''));

            if ($username === '' || empty($account['platform_id'])) {
                continue;
            }

            TalentSocialAccount::query()
                ->with('talent')
                ->where('platform_id', $account['platform_id'])
                ->where('username', $username)
                ->get()
                ->filter(fn (TalentSocialAccount $a) => $a->talent && ! $a->talent->trashed())
                ->each(fn (TalentSocialAccount $a) => $add(
                    $a->talent,
                    ($platforms[$a->platform_id] ?? 'Platform').' @'.$username.' sama',
                ));
        }

        return array_values(array_map(fn (array $row) => [
            'ulid' => $row['talent']->ulid,
            'name' => $row['talent']->name,
            'reasons' => array_values(array_unique($row['reasons'])),
        ], $found));
    }
}
