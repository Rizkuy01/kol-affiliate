<?php

namespace App\Http\Controllers\Internal;

use App\Domain\Dashboard\AdminDashboard;
use App\Domain\Dashboard\DashboardFilters;
use App\Domain\Dashboard\FinanceDashboard;
use App\Domain\Dashboard\SuperadminDashboard;
use App\Domain\Talent\Enums\TalentStatus;
use App\Domain\Talent\Models\Talent;
use App\Domain\User\Enums\Role;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dashboard sesuai role (FR-DSH-01..05). Bagian Admin, Finance, dan Superadmin
 * sudah tersedia; bagian Management menyusul.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $isAdmin = $user->hasRole(Role::Admin->value);
        // Superadmin hanya melihat kondisi sistem (FR-DSH-04), bukan data operasional.
        $isSuperadmin = $user->hasRole(Role::Superadmin->value);
        $isFinance = $user->hasRole(Role::Finance->value);

        $filters = null;
        if ($isAdmin || $isFinance) {
            $input = $request->validate([
                'dari' => ['nullable', 'date'],
                'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
                'campaign' => ['nullable', 'integer'],
                'pic' => ['nullable', 'integer'],
            ]);
            $filters = DashboardFilters::from($input);
        }

        return Inertia::render('internal/dashboard', [
            'talentStats' => ! $isAdmin && ! $isSuperadmin && ! $isFinance && $user->can('viewAny', Talent::class) ? $this->talentStats() : null,
            'system' => $isSuperadmin ? (new SuperadminDashboard)->toArray() : null,
            'admin' => $filters && $isAdmin ? (new AdminDashboard($filters))->toArray() : null,
            'finance' => $filters && $isFinance ? (new FinanceDashboard($filters))->toArray() : null,
            'filters' => $filters?->toArray(),
            'filterOptions' => $filters ? DashboardFilters::options() : null,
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
