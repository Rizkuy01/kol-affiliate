<?php

namespace Database\Seeders;

use App\Domain\Campaign\Actions\SaveCampaign;
use App\Domain\Campaign\Enums\CampaignStatus;
use App\Domain\Campaign\Models\Campaign;
use App\Models\User;
use Database\Seeders\Support\DemoTheme;
use Illuminate\Database\Seeder;

/**
 * Contoh campaign untuk lingkungan lokal saja (dipanggil DatabaseSeeder di `local`).
 */
class CampaignDemoSeeder extends Seeder
{
    /** Campaign dari tema demo: [nama, mulai (hari dari sekarang), durasi (hari), status, tujuan]. */
    public function run(): void
    {
        $pic = User::query()->where('email', 'admin@kol.test')->first();

        if (! $pic) {
            return;
        }

        $save = app(SaveCampaign::class);

        foreach (DemoTheme::get('demo_campaigns') as [$name, $startOffset, $duration, $status, $objective]) {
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
