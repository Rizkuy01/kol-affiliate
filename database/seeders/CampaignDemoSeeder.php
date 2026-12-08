<?php

namespace Database\Seeders;

use App\Domain\Campaign\Actions\SaveCampaign;
use App\Domain\Campaign\Enums\CampaignStatus;
use App\Domain\Campaign\Models\Campaign;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Contoh campaign untuk lingkungan lokal saja (dipanggil DatabaseSeeder di `local`).
 */
class CampaignDemoSeeder extends Seeder
{
    /**
     * [nama, mulai (hari dari sekarang), durasi (hari), status, tujuan]
     */
    private const CAMPAIGNS = [
        ['Ramadan Glow 2026', -40, 30, 'completed', 'Meningkatkan penjualan paket skincare selama Ramadan.'],
        ['Launching Serum Vitamin C', -10, 45, 'active', 'Awareness produk baru lewat review KOL beauty.'],
        ['Back to School Gadget', -3, 30, 'active', 'Mendorong penjualan aksesori gadget lewat affiliate.'],
        ['Harbolnas 12.12', 10, 7, 'draft', 'Lonjakan penjualan affiliate di marketplace saat Harbolnas.'],
        ['Kolaborasi Home Living Q1', 30, 60, 'draft', null],
    ];

    public function run(): void
    {
        $pic = User::query()->where('email', 'admin@kol.test')->first();

        if (! $pic) {
            return;
        }

        $save = app(SaveCampaign::class);

        foreach (self::CAMPAIGNS as [$name, $startOffset, $duration, $status, $objective]) {
            if (Campaign::query()->where('name', $name)->exists()) {
                continue;
            }

            $start = now()->addDays($startOffset)->startOfDay();

            $campaign = $save->handle(new Campaign, [
                'name' => $name,
                'description' => "Campaign contoh: {$name}.",
                'objective' => $objective,
                'start_date' => $start,
                'end_date' => $start->copy()->addDays($duration),
                'pic_user_id' => $pic->id,
            ]);

            $campaign->status = CampaignStatus::from($status);
            $campaign->save();
        }
    }
}
