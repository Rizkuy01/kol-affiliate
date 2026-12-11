<?php

namespace App\Http\Controllers\Internal\Report;

use App\Domain\Dashboard\DashboardFilters;
use App\Domain\Export\Exporter;
use App\Domain\Report\Report;
use App\Domain\Report\Reports\BarterReport;
use App\Domain\Report\Reports\CampaignReport;
use App\Domain\Report\Reports\CollaborationReport;
use App\Domain\Report\Reports\ContentReport;
use App\Domain\Report\Reports\PaymentReport;
use App\Domain\Report\Reports\PortalReport;
use App\Domain\Report\Reports\ShipmentReport;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Laporan RPT-01..07 (FR-RPT) dan export-nya (FR-DAT-03). Akses per laporan
 * dibatasi middleware permission di routes/internal.php.
 */
class ReportController extends Controller
{
    /**
     * Jenis laporan (segmen URL) → kelas laporan beserta permission-nya (SRS §5.14).
     *
     * @var array<string, array{class: class-string<Report>, permission: string}>
     */
    public const REPORTS = [
        'kerja-sama' => ['class' => CollaborationReport::class, 'permission' => 'reports.operational'],
        'produk-barter' => ['class' => BarterReport::class, 'permission' => 'reports.finance'],
        'pengiriman' => ['class' => ShipmentReport::class, 'permission' => 'reports.operational'],
        'konten' => ['class' => ContentReport::class, 'permission' => 'reports.operational'],
        'pembayaran' => ['class' => PaymentReport::class, 'permission' => 'reports.finance'],
        'campaign' => ['class' => CampaignReport::class, 'permission' => 'reports.operational'],
        'portal-talent' => ['class' => PortalReport::class, 'permission' => 'talents.invite'],
    ];

    public function show(Request $request, string $jenis): Response
    {
        $report = $this->report($request, $jenis);
        $supported = $report->supportedFilters();

        return Inertia::render("internal/laporan/{$jenis}", [
            ...$report->data(),
            'report' => [
                'jenis' => $jenis,
                'title' => $report->title(),
                'filters' => $supported,
            ],
            'filters' => $supported === [] ? null : $this->filters($request)->toArray(),
            'filterOptions' => $supported === [] ? null : DashboardFilters::options(),
        ]);
    }

    public function export(Request $request, Exporter $exporter, string $jenis): StreamedResponse
    {
        $request->validate(['format' => ['nullable', Rule::in(Exporter::FORMATS)]]);

        return $exporter->download($this->report($request, $jenis)->export(), $request->query('format', 'xlsx'));
    }

    private function report(Request $request, string $jenis): Report
    {
        $class = self::REPORTS[$jenis]['class'] ?? abort(404);

        return new $class($this->filters($request), $request->user(), $request->validate($class::rules()));
    }

    private function filters(Request $request): DashboardFilters
    {
        return DashboardFilters::from($request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
            'campaign' => ['nullable', 'integer'],
            'pic' => ['nullable', 'integer'],
        ], [], ['dari' => 'tanggal awal', 'sampai' => 'tanggal akhir']));
    }
}
