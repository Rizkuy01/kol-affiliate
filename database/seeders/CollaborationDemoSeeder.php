<?php

namespace Database\Seeders;

use App\Domain\Campaign\Models\Campaign;
use App\Domain\Collaboration\Actions\SaveCollaboration;
use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Talent\Models\Talent;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Contoh collaboration untuk lingkungan lokal saja (dipanggil DatabaseSeeder di `local`).
 */
class CollaborationDemoSeeder extends Seeder
{
    /**
     * [talent, campaign (nama) atau null, jenis, status, hari sejak kesepakatan, catatan untuk talent]
     */
    private const COLLABORATIONS = [
        ['Nadia Kusuma', 'Launching Serum Vitamin C', 'kol', 'in_progress', 6, 'Mohon unggah draft video sebelum tayang untuk direview.'],
        ['Aulia Putri', 'Launching Serum Vitamin C', 'kol', 'agreed', 2, null],
        ['Dimas Pratama', 'Back to School Gadget', 'kol', 'in_progress', 3, 'Sebutkan kode voucher di caption.'],
        ['Sinta Dewi', 'Back to School Gadget', 'affiliate', 'draft', 0, null],
        ['Nadia Kusuma', 'Ramadan Glow 2026', 'kol', 'completed', 40, null],
        ['Kevin Wijaya', null, 'kol', 'on_hold', 10, null],
    ];

    public function run(): void
    {
        $pic = User::query()->where('email', 'admin@kol.test')->first();

        if (! $pic || Collaboration::query()->exists()) {
            return;
        }

        $save = app(SaveCollaboration::class);

        foreach (self::COLLABORATIONS as [$talentName, $campaignName, $type, $status, $daysAgo, $notes]) {
            $talent = Talent::query()->where('name', $talentName)->first();

            if (! $talent) {
                continue;
            }

            $collaboration = $save->handle(new Collaboration, [
                'talent_id' => $talent->id,
                'campaign_id' => $campaignName ? Campaign::query()->where('name', $campaignName)->value('id') : null,
                'type' => $type,
                'agreement_date' => now()->subDays($daysAgo)->toDateString(),
                'pic_user_id' => $pic->id,
                'notes_for_talent' => $notes,
            ]);

            $collaboration->status = CollaborationStatus::from($status);
            $collaboration->status_before_hold = $status === 'on_hold' ? CollaborationStatus::Agreed : null;
            $collaboration->save();
        }
    }
}
