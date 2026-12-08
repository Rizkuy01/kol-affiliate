<?php

namespace App\Domain\Talent\Actions;

use App\Domain\ActivityLog\ActivityRecorder;
use App\Domain\Talent\Models\Talent;
use App\Domain\Talent\Models\TalentAddress;
use App\Domain\Talent\Models\TalentSocialAccount;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Menyimpan talent beserta niche, akun sosial, dan alamat (FR-TAL-02).
 * Data sensitif tidak lewat sini, melainkan UpdateTalentSensitiveData.
 */
class SaveTalent
{
    public const BASIC_FIELDS = ['name', 'email', 'phone', 'is_kol', 'is_affiliate', 'status', 'internal_notes'];

    public function __construct(private readonly ActivityRecorder $recorder) {}

    /**
     * @param  array<string, mixed>  $data  Data tervalidasi dari TalentRequest.
     */
    public function handle(Talent $talent, array $data): Talent
    {
        return DB::transaction(function () use ($talent, $data) {
            $talent->fill(Arr::only($data, self::BASIC_FIELDS))->save();

            $this->syncNiches($talent, array_map('intval', $data['niche_ids'] ?? []));
            $this->syncSocialAccounts($talent, $data['social_accounts'] ?? []);
            $this->syncAddresses($talent, $data['addresses'] ?? []);

            return $talent;
        });
    }

    /**
     * Pivot tidak memicu event model, jadi perubahannya dicatat manual.
     *
     * @param  list<int>  $ids
     */
    private function syncNiches(Talent $talent, array $ids): void
    {
        $before = $talent->niches()->pluck('name')->all();
        $result = $talent->niches()->sync($ids);

        if ($result['attached'] === [] && $result['detached'] === []) {
            return;
        }

        $after = $talent->niches()->pluck('name')->all();
        $this->recorder->changes($talent, 'Niche diubah', ['niches' => $after], ['niches' => $before]);
    }

    /**
     * Baris dengan `id` milik talent ini diperbarui, tanpa `id` ditambahkan,
     * dan yang tidak dikirim lagi dihapus. Setiap perubahan tercatat per akun.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    private function syncSocialAccounts(Talent $talent, array $rows): void
    {
        $existing = $talent->socialAccounts()->get()->keyBy('id');
        $kept = [];

        foreach ($rows as $row) {
            $attributes = Arr::only($row, ['platform_id', 'username', 'url', 'followers']);
            $account = isset($row['id']) ? $existing->get((int) $row['id']) : null;

            if ($account) {
                $account->update($attributes);
                $kept[] = $account->id;
            } else {
                $talent->socialAccounts()->create($attributes);
            }
        }

        $existing->except($kept)->each(fn (TalentSocialAccount $account) => $account->delete());
    }

    /**
     * Tepat satu alamat utama: yang pertama ditandai, atau alamat pertama.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    private function syncAddresses(Talent $talent, array $rows): void
    {
        $rows = array_values($rows);
        $primaryIndex = array_key_first(array_filter($rows, fn (array $row) => ! empty($row['is_primary']))) ?? 0;

        $existing = $talent->addresses()->get()->keyBy('id');
        $kept = [];

        foreach ($rows as $index => $row) {
            $attributes = Arr::only($row, ['label', 'recipient_name', 'phone', 'address_line', 'city', 'province', 'postal_code']);
            $attributes['is_primary'] = $index === $primaryIndex;

            $address = isset($row['id']) ? $existing->get((int) $row['id']) : null;

            if ($address) {
                $address->update($attributes);
                $kept[] = $address->id;
            } else {
                $talent->addresses()->create($attributes);
            }
        }

        $existing->except($kept)->each(fn (TalentAddress $address) => $address->delete());
    }
}
