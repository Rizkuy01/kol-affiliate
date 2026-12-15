<?php

namespace Database\Seeders;

use App\Domain\MasterData\Models\Niche;
use App\Domain\MasterData\Models\Platform;
use App\Domain\Talent\Models\Talent;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Contoh talent untuk lingkungan lokal saja (dipanggil DatabaseSeeder di `local`).
 * Akun talent@kol.test ditautkan ke talent pertama agar portal dapat dicoba.
 */
class TalentDemoSeeder extends Seeder
{
    /**
     * [nama, email, telepon, kol, affiliate, status, niche (kode), akun [platform kode, username, followers]]
     */
    private const TALENTS = [
        ['Nadia Kusuma', 'talent@kol.test', '081288412209', true, true, 'active', ['parenting', 'food-beverage'], [['tiktok', 'nadiakusuma', 182000], ['instagram', 'nadiakusuma', 96500]]],
        ['Dimas Pratama', 'dimas.tech@contoh.id', '081344209102', true, false, 'active', ['parenting', 'education'], [['instagram', 'dimas.tech', 54000], ['tiktok', 'dimas.tech', 21000]]],
        ['Sinta Dewi', 'sinta.dewi@contoh.id', '085711903341', false, true, 'active', ['lifestyle', 'parenting'], [['tiktok', 'sintashopee', 12500], ['shopee', 'sintashopee', null]]],
        ['Kevin Wijaya', null, '081177624500', true, false, 'prospect', ['food-beverage'], [['instagram', 'kevinreview', 8700]]],
        ['Aulia Putri', 'aulia.daily@contoh.id', '082199021184', true, true, 'active', ['parenting', 'lifestyle'], [['tiktok', 'aulia.daily', 240000], ['shopee', 'aulia.daily', null]]],
        ['Raka Mahendra', 'rakafit@contoh.id', '087855107823', false, true, 'inactive', ['health-fitness'], [['tiktok', 'rakafit', 15300]]],
    ];

    public function run(): void
    {
        $niches = Niche::query()->pluck('id', 'code');
        $platforms = Platform::query()->pluck('id', 'code');

        foreach (self::TALENTS as [$name, $email, $phone, $kol, $affiliate, $status, $nicheCodes, $accounts]) {
            if (Talent::query()->where('name', $name)->exists()) {
                continue;
            }

            $talent = Talent::create([
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'is_kol' => $kol,
                'is_affiliate' => $affiliate,
                'status' => $status,
            ]);

            $talent->niches()->sync($niches->only($nicheCodes)->values());

            foreach ($accounts as [$platform, $username, $followers]) {
                if ($platforms->has($platform)) {
                    $talent->socialAccounts()->create([
                        'platform_id' => $platforms[$platform],
                        'username' => $username,
                        'url' => null,
                        'followers' => $followers,
                    ]);
                }
            }

            $talent->addresses()->create([
                'label' => 'Rumah',
                'recipient_name' => $name,
                'phone' => $phone,
                'address_line' => 'Jl. Contoh No. 1',
                'city' => 'Jakarta Selatan',
                'province' => 'DKI Jakarta',
                'postal_code' => '12345',
                'is_primary' => true,
            ]);

            if ($email && ($user = User::query()->where('email', $email)->first())) {
                $talent->user()->associate($user)->save();
                $user->update(['name' => $name]);
            }
        }
    }
}
