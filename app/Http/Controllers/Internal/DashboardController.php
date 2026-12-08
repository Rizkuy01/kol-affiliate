<?php

namespace App\Http\Controllers\Internal;

use App\Domain\Talent\Enums\TalentStatus;
use App\Domain\Talent\Models\Talent;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dashboard sesuai role (FR-DSH-01..05). Isi kartu ditambahkan bertahap
 * seiring modul operasional selesai.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        return Inertia::render('internal/dashboard', [
            'talentStats' => $request->user()->can('viewAny', Talent::class) ? $this->talentStats() : null,
        ]);
    }

    /**
     * @return array{total: int, active: int, prospect: int, portal: int}
     */
    private function talentStats(): array
    {
        $byStatus = Talent::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'total' => (int) $byStatus->sum(),
            'active' => (int) ($byStatus[TalentStatus::Active->value] ?? 0),
            'prospect' => (int) ($byStatus[TalentStatus::Prospect->value] ?? 0),
            'portal' => Talent::query()->whereNotNull('user_id')->count(),
        ];
    }
}
