<?php

namespace Modules\DocumentSystem\Http\Controllers\Api;

use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Modules\DocumentSystem\Entities\Document;
use Modules\DocumentSystem\Entities\JsaDocument;
use Modules\DocumentSystem\Entities\PtwDocument;

class DocumentSystemWidgetController extends Controller
{
    /**
     * GET /api/portal/document-system/stats
     *
     * Query params:
     *   - years     : comma-separated years, e.g. "2025,2026"  (default: current year)
     *   - months    : comma-separated months 1-12, e.g. "1,2,3" (optional)
     *   - companies : comma-separated company IDs (optional)
     */
    public function stats(Request $request)
    {
        $now = Carbon::now();

        // ── Parse filter params ───────────────────────────────────────────────
        $years = $request->filled('years')
            ? array_filter(array_map('intval', explode(',', $request->query('years'))))
            : [$now->year];

        $months = $request->filled('months')
            ? array_filter(array_map('intval', explode(',', $request->query('months'))))
            : [];

        $companyIds = $request->filled('companies')
            ? array_filter(array_map('intval', explode(',', $request->query('companies'))))
            : [];

        // ── Base query builders ───────────────────────────────────────────────
        $docQuery = fn () => $this->applyFilters(Document::query(), $years, $months, $companyIds, 'doc_created');
        $jsaQuery = fn () => $this->applyFilters(JsaDocument::query(), $years, $months, $companyIds, 'doc_created');
        $ptwQuery = fn () => $this->applyFilters(PtwDocument::query(), $years, $months, $companyIds, 'doc_created');

        // ── Category breakdown (Active status = '5') ─────────────────────────
        $categoryBreakdown = [
            ['name' => 'Document',           'value' => (clone $docQuery())->where('status', '5')->count()],
            ['name' => 'Job Safety Analysis', 'value' => (clone $jsaQuery())->where('status', '5')->count()],
            ['name' => 'Permit to Work',      'value' => (clone $ptwQuery())->where('status', '5')->count()],
        ];

        // ── Donut: Active vs Obsolete (all three doc types combined) ─────────
        $totalActive   = array_sum(array_column($categoryBreakdown, 'value'));
        $totalObsolete = (clone $docQuery())->whereIn('status', ['7', '8'])->count()
                       + (clone $jsaQuery())->where('is_obsolate', true)->count()
                       + (clone $ptwQuery())->where('status', '6')->count();
        $totalAll      = $totalActive + $totalObsolete;

        $activePercent   = $totalAll > 0 ? round(($totalActive   / $totalAll) * 100) : 0;
        $obsoletePercent = $totalAll > 0 ? round(($totalObsolete / $totalAll) * 100) : 0;

        // ── YTD target vs actual ──────────────────────────────────────────────
        // "target" = all non-draft docs created in the period
        // "actual" = active docs (status 5) in the period
        $ytdTarget = (clone $docQuery())->whereNotIn('status', ['1'])->count()
                   + (clone $jsaQuery())->whereNotIn('status', ['1'])->count()
                   + (clone $ptwQuery())->whereNotIn('status', ['1'])->count();
        $ytdActual = $totalActive;

        // ── Monthly comparison ────────────────────────────────────────────────
        $thisMonth     = !empty($months) ? $months[0] : $now->month;
        $thisMonthYear = $years[0]; // primary year filter
        $lastMonthDt   = Carbon::create($thisMonthYear, $thisMonth, 1)->subMonth();
        $lastMonth     = $lastMonthDt->month;
        $lastMonthYear = $lastMonthDt->year;

        $thisMonthDone   = $this->countActiveInMonth($thisMonth, $thisMonthYear, $companyIds);
        $thisMonthTarget = $this->countNonDraftInMonth($thisMonth, $thisMonthYear, $companyIds);
        $thisMonthPct    = $thisMonthTarget > 0 ? round(($thisMonthDone / $thisMonthTarget) * 100) : 0;

        $pastMonthDone   = $this->countActiveInMonth($lastMonth, $lastMonthYear, $companyIds);
        $pastMonthTarget = $this->countNonDraftInMonth($lastMonth, $lastMonthYear, $companyIds);
        $pastMonthPct    = $pastMonthTarget > 0 ? round(($pastMonthDone / $pastMonthTarget) * 100) : 0;

        $monthMark = $thisMonthDone >= $pastMonthDone ? 'up' : 'down';

        // ── Yearly comparison ─────────────────────────────────────────────────
        $thisYear = $years[0]; // primary year filter
        $lastYear = $years[0] - 1;

        $thisYearDone   = $this->countActiveInYear($thisYear, $companyIds);
        $thisYearTarget = $this->countNonDraftInYear($thisYear, $companyIds);
        $thisYearPct    = $thisYearTarget > 0 ? round(($thisYearDone / $thisYearTarget) * 100) : 0;

        $pastYearDone   = $this->countActiveInYear($lastYear, $companyIds);
        $pastYearTarget = $this->countNonDraftInYear($lastYear, $companyIds);
        $pastYearPct    = $pastYearTarget > 0 ? round(($pastYearDone / $pastYearTarget) * 100) : 0;

        $yearMark = $thisYearDone >= $pastYearDone ? 'up' : 'down';

        // ── Status breakdown (Active, Ongoing, Draft, Obsolete, JSA, PTW) ─────
        $baseDoc = Document::query();
        $baseJsa = JsaDocument::query();
        $basePtw = PtwDocument::query();
        if (!empty($companyIds)) {
            $baseDoc->whereIn('company_id', $companyIds);
            $baseJsa->whereIn('company_id', $companyIds);
            $basePtw->whereIn('company_id', $companyIds);
        }
        $statusBreakdown = [
            'active'   => (clone $baseDoc)->where('status', '5')->count(),
            'ongoing'  => (clone $baseDoc)->whereIn('status', ['1', '3', '4', '6'])->count(),
            'draft'    => (clone $baseDoc)->where('status', '2')->count(),
            'obsolete' => (clone $baseDoc)->where('is_obsolate', true)
                ->whereIn('id', function($q) {
                    $q->select('id')
                      ->from('document_system_documents')
                      ->whereIn(\Illuminate\Support\Facades\DB::raw('(document_number, revision)'), function($sub) {
                          $sub->select('document_number', \Illuminate\Support\Facades\DB::raw('MAX(revision)'))
                              ->from('document_system_documents')
                              ->where('is_obsolate', true)
                              ->groupBy('document_number');
                      });
                })->count(),
            'jsa_active' => (clone $baseJsa)->where('status', '5')->count(),
            'ptw_active' => (clone $basePtw)->where('status', '5')->count(),
        ];
        $statusBreakdown['total'] = $statusBreakdown['active'] + $statusBreakdown['ongoing'] + $statusBreakdown['draft'] + $statusBreakdown['obsolete'];

        // ── CCOW Distribution Chart ──────────────────────────────────────────
        $ccowCol = \Illuminate\Support\Facades\Schema::hasColumn('companies', 'ccow_id') ? 'ccow_id' : 'parent_company_id';

        $rawCcowQuery = \Illuminate\Support\Facades\DB::table('document_system_documents as d')
            ->join('companies as c', 'd.company_id', '=', 'c.id')
            ->leftJoin('companies as ccow', "c.{$ccowCol}", '=', 'ccow.id')
            ->select(
                \Illuminate\Support\Facades\DB::raw('COALESCE(ccow.id, c.id) as ccow_id'),
                \Illuminate\Support\Facades\DB::raw('COALESCE(ccow.company_name, c.company_name) as ccow_name'),
                \Illuminate\Support\Facades\DB::raw('COALESCE(ccow.document_code, c.document_code) as ccow_code'),
                'd.document_level',
                \Illuminate\Support\Facades\DB::raw('COUNT(*) as total'),
                \Illuminate\Support\Facades\DB::raw("SUM(CASE WHEN d.status = '5' THEN 1 ELSE 0 END) as update_count"),
                \Illuminate\Support\Facades\DB::raw("SUM(CASE WHEN d.status IN ('7','8') OR d.is_obsolate = 1 THEN 1 ELSE 0 END) as tidak_update_count")
            )
            ->whereNull('c.deleted_at')
            ->where(function ($q) {
                $q->where('c.company_name', 'not like', '%pari%')
                  ->whereNotIn('c.document_code', ['PC', 'PAC', 'AMC']);
            })
            ->whereNotNull('d.document_level')
            ->whereNotIn('d.document_level', ['MEMO']);

        if (!empty($companyIds)) {
            $rawCcowQuery->where(function ($q) use ($companyIds, $ccowCol) {
                $q->whereIn('c.id', $companyIds)
                  ->orWhereIn("c.{$ccowCol}", $companyIds);
            });
        }

        $rawCcowCounts = $rawCcowQuery
            ->groupBy('ccow_id', 'ccow_name', 'ccow_code', 'd.document_level')
            ->get()
            ->groupBy('ccow_id');

        $ccowListQuery = \Illuminate\Support\Facades\DB::table('document_system_documents as d')
            ->join('companies as c', 'd.company_id', '=', 'c.id')
            ->leftJoin('companies as ccow', "c.{$ccowCol}", '=', 'ccow.id')
            ->select(
                \Illuminate\Support\Facades\DB::raw('COALESCE(ccow.id, c.id) as id'),
                \Illuminate\Support\Facades\DB::raw('COALESCE(ccow.company_name, c.company_name) as company_name'),
                \Illuminate\Support\Facades\DB::raw('COALESCE(ccow.document_code, c.document_code) as document_code')
            )
            ->whereNull('c.deleted_at')
            ->where(function ($q) {
                $q->where('c.company_name', 'not like', '%pari%')
                  ->whereNotIn('c.document_code', ['PC', 'PAC', 'AMC']);
            });

        if (!empty($companyIds)) {
            $ccowListQuery->where(function ($q) use ($companyIds, $ccowCol) {
                $q->whereIn('c.id', $companyIds)
                  ->orWhereIn("c.{$ccowCol}", $companyIds);
            });
        }

        $ccowList = $ccowListQuery->distinct()->get();

        $docLevels = ['SOP', 'TS', 'WIN', 'FORM'];
        $ccowChartData = [];
        foreach ($ccowList as $ccow) {
            $code = strtoupper(trim($ccow->document_code ?? ''));
            if (stripos($ccow->company_name, 'pari') !== false || in_array($code, ['PC', 'PAC', 'AMC'])) {
                continue;
            }
            if ($code === 'JAC') {
                $code = 'JUC';
            }

            $ccowRows = $rawCcowCounts->get($ccow->id, collect());
            $byLevel  = $ccowRows->keyBy('document_level');

            $levelData = [];
            $totalAll = 0;
            $updateAll = 0;
            $tidakUpdateAll = 0;

            foreach ($docLevels as $level) {
                $row         = $byLevel->get($level);
                $total       = $row ? (int) $row->total             : 0;
                $updateCount = $row ? (int) $row->update_count      : 0;
                $tidakUpdate = $row ? (int) $row->tidak_update_count : 0;
                $pctUpdate   = $total > 0 ? round(($updateCount / $total) * 100, 1) : 0;

                $totalAll       += $total;
                $updateAll      += $updateCount;
                $tidakUpdateAll += $tidakUpdate;

                $levelData[$level] = [
                    'total'        => $total,
                    'update'       => $updateCount,
                    'tidak_update' => $tidakUpdate,
                    'pct_update'   => $pctUpdate,
                ];
            }

            $ccowChartData[] = [
                'id'           => $ccow->id,
                'ccow_name'    => $ccow->company_name,
                'ccow_code'    => $code,
                'total'        => $totalAll,
                'update'       => $updateAll,
                'tidak_update' => $tidakUpdateAll,
                'levels'       => $levelData,
            ];
        }

        $ccowOrder = ['AMI', 'MAC', 'LAC', 'JUC', 'KAC', 'SBC', 'RAC'];
        usort($ccowChartData, function ($a, $b) use ($ccowOrder) {
            $idxA = array_search($a['ccow_code'], $ccowOrder);
            $idxB = array_search($b['ccow_code'], $ccowOrder);
            $idxA = $idxA === false ? 999 : $idxA;
            $idxB = $idxB === false ? 999 : $idxB;
            return $idxA <=> $idxB;
        });

        return ResponseFormatter::success([
            'ytd' => [
                'target' => $ytdTarget,
                'actual' => $ytdActual,
            ],
            'status_breakdown'   => $statusBreakdown,
            'ccow_chart'         => $ccowChartData,
            'category_breakdown' => $categoryBreakdown,
            'donut' => [
                'active'   => ['target' => 30, 'actual' => $activePercent],
                'obsolete' => ['target' => 80, 'actual' => $obsoletePercent],
            ],
            'summary_monthly' => [
                'this_month_done'    => $thisMonthDone,
                'this_month_target'  => $thisMonthTarget,
                'this_month_percent' => $thisMonthPct,
                'this_month_mark'    => $monthMark,
                'past_month_done'    => $pastMonthDone,
                'past_month_target'  => $pastMonthTarget,
                'past_month_percent' => $pastMonthPct,
            ],
            'summary_yearly' => [
                'this_year_done'    => $thisYearDone,
                'this_year_target'  => $thisYearTarget,
                'this_year_percent' => $thisYearPct,
                'this_year_mark'    => $yearMark,
                'past_year_done'    => $pastYearDone,
                'past_year_target'  => $pastYearTarget,
                'past_year_percent' => $pastYearPct,
            ],
        ], 'Document system metrics retrieved successfully');
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    /**
     * Apply year/month/company filters to a query builder.
     */
    private function applyFilters($query, array $years, array $months, array $companyIds, string $dateCol)
    {
        $query->whereYear($dateCol, $years[0]); // primary year filter

        if (count($years) > 1) {
            // If multiple years, use whereIn on the year part
            $query->where(function ($q) use ($years, $dateCol) {
                foreach ($years as $y) {
                    $q->orWhereYear($dateCol, $y);
                }
            });
        }

        if (!empty($months)) {
            $query->whereIn(\Illuminate\Support\Facades\DB::raw("MONTH($dateCol)"), $months);
        }

        if (!empty($companyIds)) {
            $query->whereIn('company_id', $companyIds);
        }

        return $query;
    }

    private function countActiveInMonth(int $month, int $year, array $companyIds): int
    {
        $count = 0;
        foreach ([Document::class, JsaDocument::class, PtwDocument::class] as $model) {
            $q = $model::query()
                ->where('status', '5')
                ->whereMonth('doc_created', $month)
                ->whereYear('doc_created', $year);
            if (!empty($companyIds)) {
                $q->whereIn('company_id', $companyIds);
            }
            $count += $q->count();
        }
        return $count;
    }

    private function countNonDraftInMonth(int $month, int $year, array $companyIds): int
    {
        $count = 0;
        foreach ([Document::class, JsaDocument::class, PtwDocument::class] as $model) {
            $q = $model::query()
                ->whereNotIn('status', ['1'])
                ->whereMonth('doc_created', $month)
                ->whereYear('doc_created', $year);
            if (!empty($companyIds)) {
                $q->whereIn('company_id', $companyIds);
            }
            $count += $q->count();
        }
        return $count;
    }

    private function countActiveInYear(int $year, array $companyIds): int
    {
        $count = 0;
        foreach ([Document::class, JsaDocument::class, PtwDocument::class] as $model) {
            $q = $model::query()
                ->where('status', '5')
                ->whereYear('doc_created', $year);
            if (!empty($companyIds)) {
                $q->whereIn('company_id', $companyIds);
            }
            $count += $q->count();
        }
        return $count;
    }

    private function countNonDraftInYear(int $year, array $companyIds): int
    {
        $count = 0;
        foreach ([Document::class, JsaDocument::class, PtwDocument::class] as $model) {
            $q = $model::query()
                ->whereNotIn('status', ['1'])
                ->whereYear('doc_created', $year);
            if (!empty($companyIds)) {
                $q->whereIn('company_id', $companyIds);
            }
            $count += $q->count();
        }
        return $count;
    }
}