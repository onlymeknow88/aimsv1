<?php

namespace Modules\DashboardPortal\Http\Controllers\Api;

use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use App\Services\UserActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\DashboardPortal\app\Models\SafetyPerformance;

class SafetyPerformanceController extends Controller
{
    const METRICS = [
        ['key' => 'aifr',   'label' => 'AIFR'],
        ['key' => 'ainfr',  'label' => 'AINFR'],
        ['key' => 'lti_fr', 'label' => 'LTI FR'],
        ['key' => 'lti_sr', 'label' => 'LTI SR'],
    ];

    public function index(Request $request)
    {
        try {
            $limit  = $request->query('limit', 10);
            $search = $request->query('search', '');
            $page   = $request->query('page', 1);
            $ccowId = $request->query('ccow_id', '');

            $query = SafetyPerformance::with('ccow:id,company_name,document_code');
            if (!empty($search)) {
                $query->where(function ($q) use ($search) {
                    $q->where('month', 'like', "%{$search}%")
                      ->orWhereHas('ccow', function ($cq) use ($search) {
                          $cq->where('company_name', 'like', "%{$search}%")
                             ->orWhere('document_code', 'like', "%{$search}%");
                      });
                });
            }

            if (!empty($ccowId)) {
                $query->where('ccow_id', $ccowId);
            }

            $data = $query->orderBy('month', 'desc')->paginate($limit, ['*'], 'page', $page);
            return ResponseFormatter::success($data, 'Safety performance data retrieved successfully');
        } catch (\Exception $e) {
            return ResponseFormatter::error('Error: ' . $e->getMessage(), 500);
        }
    }

    public function ccows()
    {
        try {
            $ccows = DB::table('companies')
                ->select('id', 'company_name', 'document_code', 'type')
                ->whereRaw("UPPER(type) = 'INTERNAL'")
                ->orderBy('company_name')
                ->get();

            return ResponseFormatter::success($ccows, 'CCOW list retrieved');
        } catch (\Exception $e) {
            return ResponseFormatter::error('Error: ' . $e->getMessage(), 500);
        }
    }

    public function store(Request $request)
    {
        try {
            $request->validate([
                'ccow_id'     => 'nullable|uuid|exists:companies,id',
                'month'       => 'required|date_format:Y-m',
                'aifr'        => 'required|numeric|min:0',
                'aifr_ytd'    => 'nullable|numeric|min:0',
                'ainfr'       => 'required|numeric|min:0',
                'ainfr_ytd'   => 'nullable|numeric|min:0',
                'lti_fr'      => 'required|numeric|min:0',
                'lti_fr_ytd'  => 'nullable|numeric|min:0',
                'lti_sr'      => 'required|numeric|min:0',
                'lti_sr_ytd'  => 'nullable|numeric|min:0',
            ]);

            $input = $request->only([
                'ccow_id',
                'aifr', 'aifr_ytd',
                'ainfr', 'ainfr_ytd',
                'lti_fr', 'lti_fr_ytd',
                'lti_sr', 'lti_sr_ytd',
            ]);
            $input['user_id'] = auth()->id();
            $input['month']   = $request->input('month') . '-01';
            $input['visible'] = 'true';

            $record = SafetyPerformance::create($input);
            $record->load('ccow:id,company_name,document_code');

            UserActivityLogService::log(
                module: 'dashboard_portal', action: 'create',
                resource: 'SafetyPerformance', resourceId: $record->id,
                description: "Membuat safety performance bulan " . date('M Y', strtotime($record->month)),
                newData: $record->toArray(), request: $request,
            );

            return ResponseFormatter::success($record, 'Safety performance created', 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return ResponseFormatter::error($e->errors(), 422);
        } catch (\Exception $e) {
            return ResponseFormatter::error('Error: ' . $e->getMessage(), 500);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $record = SafetyPerformance::findOrFail($id);
            $request->validate([
                'ccow_id'     => 'nullable|uuid|exists:companies,id',
                'month'       => 'required|date_format:Y-m',
                'aifr'        => 'required|numeric|min:0',
                'aifr_ytd'    => 'nullable|numeric|min:0',
                'ainfr'       => 'required|numeric|min:0',
                'ainfr_ytd'   => 'nullable|numeric|min:0',
                'lti_fr'      => 'required|numeric|min:0',
                'lti_fr_ytd'  => 'nullable|numeric|min:0',
                'lti_sr'      => 'required|numeric|min:0',
                'lti_sr_ytd'  => 'nullable|numeric|min:0',
            ]);

            $oldData = $record->toArray();
            $input   = $request->only([
                'ccow_id',
                'aifr', 'aifr_ytd',
                'ainfr', 'ainfr_ytd',
                'lti_fr', 'lti_fr_ytd',
                'lti_sr', 'lti_sr_ytd',
            ]);
            $input['month'] = $request->input('month') . '-01';
            $record->update($input);
            $record->load('ccow:id,company_name,document_code');

            UserActivityLogService::log(
                module: 'dashboard_portal', action: 'update',
                resource: 'SafetyPerformance', resourceId: $record->id,
                description: "Update safety performance bulan " . date('M Y', strtotime($record->month)),
                oldData: $oldData, newData: $record->fresh()->toArray(), request: $request,
            );

            return ResponseFormatter::success($record->fresh(), 'Safety performance updated');
        } catch (\Illuminate\Validation\ValidationException $e) {
            return ResponseFormatter::error($e->errors(), 422);
        } catch (\Exception $e) {
            return ResponseFormatter::error('Error: ' . $e->getMessage(), 500);
        }
    }

    public function destroy(Request $request, $id)
    {
        try {
            $record  = SafetyPerformance::findOrFail($id);
            $oldData = $record->toArray();
            $record->delete();

            UserActivityLogService::log(
                module: 'dashboard_portal', action: 'delete',
                resource: 'SafetyPerformance', resourceId: (string) $id,
                description: "Hapus safety performance", oldData: $oldData, request: $request,
            );

            return ResponseFormatter::success(null, 'Safety performance deleted');
        } catch (\Exception $e) {
            return ResponseFormatter::error('Error: ' . $e->getMessage(), 500);
        }
    }

    public function bulkDestroy(Request $request)
    {
        try {
            $request->validate(['ids' => 'required|array']);
            $count = SafetyPerformance::whereIn('id', $request->input('ids'))->delete();
            return ResponseFormatter::success(['deleted' => $count], "{$count} records deleted");
        } catch (\Exception $e) {
            return ResponseFormatter::error('Error: ' . $e->getMessage(), 500);
        }
    }

    public function toggleVisible(Request $request, $id)
    {
        try {
            $record          = SafetyPerformance::findOrFail($id);
            $record->visible = $record->visible === 'true' ? 'false' : 'true';
            $record->save();
            return ResponseFormatter::success($record, 'Visibility toggled');
        } catch (\Exception $e) {
            return ResponseFormatter::error('Error: ' . $e->getMessage(), 500);
        }
    }

    /**
     * GET /api/dashboard/safety-performance/stats
     * Line chart data: per bulan, per metric (AIFR, AINFR, LTI FR, LTI SR)
     */
    public function stats(Request $request)
    {
        try {
            // Terima "years" (kanonik) atau "year" (kompatibilitas lama)
            $yearParam   = $request->query('years', $request->query('year', date('Y')));
            $parsedYears = array_filter(array_map('intval', explode(',', (string) $yearParam)));
            $primaryYear = !empty($parsedYears) ? $parsedYears[0] : (int) date('Y');

            // Terima "months" (kanonik) atau "month" (kompatibilitas lama)
            $monthParam   = $request->query('months', $request->query('month'));
            $parsedMonths = array_values(array_filter(array_map('intval', explode(',', (string) $monthParam))));

            // Ambil seluruh data bulan di tahun terpilih, akumulasi SUM per bulan atas nama PT AMI
            $query = SafetyPerformance::where('visible', 'true')
                ->whereYear('month', $primaryYear)
                ->when($request->filled('ccow_id'), fn($q) => $q->where('ccow_id', $request->query('ccow_id')));

            $rows = (clone $query)
                ->selectRaw('
                    month,
                    SUM(COALESCE(aifr, 0)) as aifr,
                    SUM(aifr_ytd) as aifr_ytd,
                    SUM(COALESCE(ainfr, 0)) as ainfr,
                    SUM(ainfr_ytd) as ainfr_ytd,
                    SUM(COALESCE(lti_fr, 0)) as lti_fr,
                    SUM(lti_fr_ytd) as lti_fr_ytd,
                    SUM(COALESCE(lti_sr, 0)) as lti_sr,
                    SUM(lti_sr_ytd) as lti_sr_ytd
                ')
                ->groupBy('month')
                ->orderBy('month', 'ASC')
                ->get();

            // Fallback: jika tahun terpilih tidak ada data sama sekali, ambil data tahun terbaru yang tersedia
            if ($rows->isEmpty()) {
                $latestYear = SafetyPerformance::where('visible', 'true')
                    ->selectRaw('YEAR(month) as yr')
                    ->orderByDesc('month')
                    ->value('yr');

                if ($latestYear) {
                    $rows = SafetyPerformance::where('visible', 'true')
                        ->whereYear('month', $latestYear)
                        ->selectRaw('
                            month,
                            SUM(COALESCE(aifr, 0)) as aifr,
                            SUM(aifr_ytd) as aifr_ytd,
                            SUM(COALESCE(ainfr, 0)) as ainfr,
                            SUM(ainfr_ytd) as ainfr_ytd,
                            SUM(COALESCE(lti_fr, 0)) as lti_fr,
                            SUM(lti_fr_ytd) as lti_fr_ytd,
                            SUM(COALESCE(lti_sr, 0)) as lti_sr,
                            SUM(lti_sr_ytd) as lti_sr_ytd
                        ')
                        ->groupBy('month')
                        ->orderBy('month', 'ASC')
                        ->get();
                }
            }

            // Sumbu X = nama metric
            $labels = collect(self::METRICS)->pluck('label')->values();

            // Setiap dataset = 1 record, label = bulan (e.g. Jan 2025)
            $colors = ['#153B73', '#FF8C24', '#2FBF71', '#2D7FF9', '#F5A623'];
            $datasets = $rows->values()->map(fn($r, $i) => [
                'label'           => date('M Y', strtotime($r->month)),
                'data'            => collect(self::METRICS)->map(fn($m) => (float) ($r->{$m['key']} ?? 0))->values(),
                'borderColor'     => $colors[$i % count($colors)],
                'backgroundColor' => $colors[$i % count($colors)],
            ])->values();

            // Trend: sumbu X = bulan, setiap dataset = 1 metric (data bulanan & data YTD murni dari database)
            $monthNames = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Aug', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Des'];
            $monthLabels   = $rows->map(function ($r) use ($monthNames) {
                $m = (int) date('n', strtotime($r->month));
                return $monthNames[$m] ?? date('M', strtotime($r->month));
            })->values();
            $trendDatasets = collect(self::METRICS)->map(function ($m) use ($rows) {
                $monthlyData = [];
                $ytdData     = [];

                foreach ($rows as $r) {
                    $monthlyData[] = (float) ($r->{$m['key']} ?? 0);
                    $ytdData[]     = $r->{$m['key'] . '_ytd'} !== null ? (float) $r->{$m['key'] . '_ytd'} : null;
                }

                return [
                    'label'   => $m['label'],
                    'key'     => $m['key'],
                    'data'    => $monthlyData,
                    'ytdData' => $ytdData,
                ];
            })->values();

            // Latest month values & latest non-null YTD
            $latest  = $rows->last();
            $summary = collect(self::METRICS)->map(function ($m) use ($latest, $rows) {
                // ponytail: hardcode AIFR M & YTD to 0.00 per user request, remove when dynamic value needed
                if ($m['key'] === 'aifr') {
                    return [
                        'label'    => $m['label'],
                        'key'      => $m['key'],
                        'value'    => 0.0,
                        'ytdValue' => 0.0,
                    ];
                }

                $latestYtd = null;
                if ($latest && $latest->{$m['key'] . '_ytd'} !== null) {
                    $latestYtd = (float) $latest->{$m['key'] . '_ytd'};
                } else {
                    foreach (array_reverse($rows->all()) as $r) {
                        if ($r->{$m['key'] . '_ytd'} !== null) {
                            $latestYtd = (float) $r->{$m['key'] . '_ytd'};
                            break;
                        }
                    }
                }

                return [
                    'label'    => $m['label'],
                    'key'      => $m['key'],
                    'value'    => $latest ? (float) ($latest->{$m['key']} ?? 0) : 0,
                    'ytdValue' => $latestYtd,
                ];
            })->values();

            return ResponseFormatter::success([
                'labels'        => $labels,
                'datasets'      => $datasets,
                'monthLabels'   => $monthLabels,
                'trendDatasets' => $trendDatasets,
                'summary'       => $summary,
            ], 'Safety performance stats retrieved');
        } catch (\Exception $e) {
            return ResponseFormatter::error('Error: ' . $e->getMessage(), 500);
        }
    }
}
