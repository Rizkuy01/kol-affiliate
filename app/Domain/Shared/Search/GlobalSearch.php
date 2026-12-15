<?php

namespace App\Domain\Shared\Search;

use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Shared\Support\SearchTerm;
use App\Domain\Shared\Support\SocialUsername;
use App\Domain\Talent\Models\Talent;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Pencarian global di header area internal (FR-DAT-01): talent berdasarkan nama,
 * username sosial, email, dan telepon; kerja sama berdasarkan nomor referensi dan
 * nama talent. Hanya kelompok yang boleh dilihat pengguna yang dicari. NPWP dan
 * rekening tidak pernah ikut dicari.
 */
final class GlobalSearch
{
    public const MIN_LENGTH = 2;

    public const LIMIT = 5;

    /**
     * @return array{talents: list<array<string, mixed>>|null, collaborations: list<array<string, mixed>>|null}
     */
    public function search(User $user, string $term): array
    {
        $term = trim($term);
        $tooShort = mb_strlen($term) < self::MIN_LENGTH;

        return [
            'talents' => $user->can('viewAny', Talent::class) ? ($tooShort ? [] : $this->talents($term)) : null,
            'collaborations' => $user->can('viewAny', Collaboration::class) ? ($tooShort ? [] : $this->collaborations($user, $term)) : null,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function talents(string $term): array
    {
        return Talent::query()
            ->with('socialAccounts.platform')
            ->where(fn (Builder $q) => $this->matchTalent($q, $term))
            ->orderBy('name')
            ->limit(self::LIMIT)
            ->get()
            ->map(function (Talent $talent) {
                $account = $talent->socialAccounts->first();

                return [
                    'ulid' => $talent->ulid,
                    'name' => $talent->name,
                    'detail' => $account ? '@'.$account->username.($account->platform ? ' · '.$account->platform->name : '') : $talent->type()?->label(),
                    'status_label' => $talent->status->label(),
                    'status_badge' => $talent->status->badge(),
                ];
            })
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function collaborations(User $user, string $term): array
    {
        $like = SearchTerm::like($term);

        return Collaboration::query()
            ->visibleTo($user)
            ->with('talent:id,name')
            ->where(fn (Builder $q) => $q
                ->whereRaw('LOWER(reference_no) LIKE ?', [$like])
                ->orWhereHas('talent', fn (Builder $t) => $t->whereRaw('LOWER(name) LIKE ?', [$like])))
            ->latest('id')
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (Collaboration $c) => [
                'ulid' => $c->ulid,
                'reference_no' => $c->reference_no,
                'talent' => $c->talent?->name,
                'status_label' => $c->status->label(),
                'status_badge' => $c->status->badge(),
            ])
            ->all();
    }

    /**
     * @param  Builder<Talent>  $q
     */
    private function matchTalent(Builder $q, string $term): void
    {
        $like = SearchTerm::like($term);
        $username = '%'.SocialUsername::normalize($term).'%';
        // Telepon disimpan +62...; "0812" dan "62812" sama-sama menemukan "+62812...".
        $digits = ltrim((string) preg_replace('/\D+/', '', $term), '0');
        if (str_starts_with($digits, '62')) {
            $digits = substr($digits, 2);
        }

        $q->whereRaw('LOWER(name) LIKE ?', [$like])
            ->orWhereRaw('LOWER(email) LIKE ?', [$like])
            ->orWhereHas('socialAccounts', fn (Builder $s) => $s->where('username', 'like', $username));

        if (strlen($digits) >= 4) {
            $q->orWhere('phone', 'like', '%'.$digits.'%');
        }
    }
}
