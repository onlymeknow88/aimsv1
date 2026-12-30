<?php

namespace Modules\FieldLeadership\Http\Controllers\Api;

use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\FieldLeadership\App\Traits\AuthorizesFlActions;

class FieldLeadershipRisksApiController extends Controller
{
    use AuthorizesFlActions;
    /**
     * GET /api/field-leadership/risks
     */
    public function index(Request $request)
    {
        $search   = $request->query('search', '');
        $page     = max(1, (int) $request->query('page', 1));
        $limit    = min(100, max(1, (int) $request->query('limit', 10)));
        $type     = $request->query('type', '');
        $status   = $request->query('status', '');
        $dateFrom = $request->query('date_from', '');
        $dateTo   = $request->query('date_to', '');

        $flSub  = DB::table('field_leaderships')->select('id', DB::raw('MAX(fl_number) as fl_number'), DB::raw('MAX(date) as date'), DB::raw('MAX(type) as type'), DB::raw('MAX(company_id) as company_id'), DB::raw('MAX(detail_company) as detail_company'))->groupBy('id');
        $catSub = DB::table('field_leadership_categories')->select('id', DB::raw('MAX(name) as name'))->groupBy('id');
        $kSub   = DB::table('field_leadership_kta_and_ttas')->select('id', DB::raw('MAX(name) as name'), DB::raw('MAX(type) as type'))->groupBy('id');
        $pSub   = DB::table('field_leadership_potency_and_consequnces')->select('id', DB::raw('MAX(name) as name'))->groupBy('id');
        $cSub   = DB::table('companies')->select('id', DB::raw('MAX(company_name) as company_name'))->groupBy('id');

        $query = DB::table('field_leadership_risks as r')
            ->leftJoinSub($flSub,  'fl',  'r.fl_id',       '=', 'fl.id')
            ->leftJoinSub($catSub, 'cat', 'r.category_id', '=', 'cat.id')
            ->leftJoinSub($kSub,   'k',   'r.type_id',     '=', 'k.id')
            ->leftJoinSub($pSub,   'p',   'r.potency_id',  '=', 'p.id')
            ->leftJoinSub($cSub,   'c',   'fl.company_id', '=', 'c.id')
            ->select([
                'r.*',
                'fl.fl_number',
                DB::raw('COALESCE(cat.name, \'—\') as category_name'),
                DB::raw('COALESCE(k.name, \'—\') as kta_name'),
                DB::raw('COALESCE(k.type, \'—\') as kta_type'),
                DB::raw('COALESCE(p.name, \'—\') as potency_name'),
                'fl.date as fl_date',
                'fl.type as fl_type',
                DB::raw('COALESCE(c.company_name, fl.detail_company) as company_name'),
            ]);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('r.risk_condition', 'like', "%{$search}%")
                  ->orWhere('r.repair_action', 'like', "%{$search}%")
                  ->orWhere('cat.name', 'like', "%{$search}%")
                  ->orWhere('fl.fl_number', 'like', "%{$search}%")
                  ->orWhere('k.name', 'like', "%{$search}%")
                  ->orWhere('c.company_name', 'like', "%{$search}%")
                  ->orWhere('fl.detail_company', 'like', "%{$search}%");
            });
        }

        if ($type) {
            if (in_array(strtoupper($type), ['TTA', 'TINDAKAN TIDAK AMAN'])) {
                $query->where(fn($q) => $q->where('k.type', 'TTA')->orWhere('k.type', 'Tindakan Tidak Aman'));
            } elseif (in_array(strtoupper($type), ['KTA', 'KONDISI TIDAK AMAN'])) {
                $query->where(fn($q) => $q->where('k.type', 'KTA')->orWhere('k.type', 'Kondisi Tidak Aman'));
            } else {
                $query->where('k.type', $type);
            }
        }

        if ($status === 'Overdue') {
            $query->where(function ($q) {
                $q->where('r.status', 'Overdue')
                  ->orWhere(fn($sq) => $sq->where('r.status', '!=', 'Closed')->whereNotNull('r.due_date')->where('r.due_date', '<', now()->toDateString()));
            });
        } elseif ($status === 'Open') {
            $query->where('r.status', 'Open')
                  ->where(function ($q) {
                      $q->whereNull('r.due_date')
                        ->orWhere('r.due_date', '>=', now()->toDateString());
                  });
        } elseif ($status) {
            $query->where('r.status', $status);
        }
        if ($dateFrom) $query->where('r.due_date', '>=', $dateFrom);
        if ($dateTo)   $query->where('r.due_date', '<=', $dateTo);

        $query->orderBy('r.due_date', 'asc');

        $total    = $query->count();
        $lastPage = max(1, (int) ceil($total / $limit));
        $offset   = ($page - 1) * $limit;
        $items    = $query->offset($offset)->limit($limit)->get();

        return ResponseFormatter::success([
            'data'         => $items,
            'current_page' => $page,
            'last_page'    => $lastPage,
            'total'        => $total,
            'per_page'     => $limit,
        ], 'Risks retrieved successfully');
    }

    /**
     * GET /api/field-leadership/risks/{id}
     */
    public function show(string $id)
    {
        $risk = DB::table('field_leadership_risks as r')
            ->leftJoin('field_leadership_categories as cat', 'r.category_id', '=', 'cat.id')
            ->leftJoin('field_leadership_kta_and_ttas as k', 'r.type_id', '=', 'k.id')
            ->leftJoin('field_leadership_potency_and_consequnces as p', 'r.potency_id', '=', 'p.id')
            ->leftJoin('field_leaderships as fl', 'r.fl_id', '=', 'fl.id')
            ->where('r.id', $id)
            ->select([
                'r.*',
                'fl.fl_number',
                DB::raw('COALESCE(cat.name, \'—\') as category_name'),
                DB::raw('COALESCE(k.name, \'—\') as kta_name'),
                DB::raw('COALESCE(p.name, \'—\') as potency_name'),
                'fl.date as fl_date', 'fl.type as fl_type',
            ])
            ->first();

        if (!$risk) {
            return ResponseFormatter::error('Risk not found', 404);
        }

        $files = DB::table('field_leadership_risk_files')
            ->where('fl_risk_id', $id)->get();

        return ResponseFormatter::success([
            'risk'  => $risk,
            'files' => $files,
        ], 'Risk retrieved successfully');
    }

    /**
     * PUT /api/field-leadership/risks/{id}
     * Update status / supervisor / type_action
     */
    public function update(Request $request, string $id)
    {
        $risk = DB::table('field_leadership_risks')->where('id', $id)->first();
        if (!$risk) {
            return ResponseFormatter::error('Risk not found', 404);
        }

        $parent = $risk->fl_id ? DB::table('field_leaderships')->where('id', $risk->fl_id)->first() : null;

        // Otorisasi: Tanggal due date kondisi berisiko boleh diubah oleh CRS / OHS / Admin,
        // atau oleh PJA yang ditugaskan saat dokumen berstatus 'On Review PJA'.
        if ($request->has('due_date')) {
            $isAssignedPjaOnReview = $parent
                && $parent->status === 'On Review PJA'
                && $this->flCanPjaReview($parent);

            if (!$this->flUserIsCrs() && !$isAssignedPjaOnReview) {
                return ResponseFormatter::error('Hanya reviewer CRS / OHS atau PJA terkait (saat On Review PJA) yang berwenang mengubah batas waktu (due date) kondisi berisiko.', 403);
            }
        } else {
            // Otorisasi aksi lainnya: maker/PJA dokumen induk atau admin modul
            if (!$parent || !$this->flCanManage($parent)) {
                return ResponseFormatter::error('Anda tidak berwenang mengubah risk ini.', 403);
            }
        }

        // Status dibatasi ke daftar yang dikenal sistem
        $allowedStatuses = array_unique(array_merge(['Open', 'Closed', 'Overdue'], \Modules\FieldLeadership\App\Support\FieldLeadershipStatus::ALL));
        $validated = $request->validate([
            'status'        => 'sometimes|in:' . implode(',', $allowedStatuses),
            'supervisor'    => 'nullable|string|max:255',
            'type_action'   => 'nullable|string|max:255',
            'repair_action' => 'nullable|string',
            'due_date'      => 'sometimes|date',
        ]);

        // "tanpa merubah status yang sudah berjalan": jika yang diedit adalah due_date dan status tidak dikirim, pertahankan status
        if ($request->has('due_date') && !$request->has('status')) {
            unset($validated['status']);
        }

        DB::table('field_leadership_risks')->where('id', $id)->update(array_merge(
            $validated,
            ['updated_at' => now()]
        ));

        // Sinkronkan batas waktu ke dokumen PICA terkait bila ada
        if (!empty($validated['due_date'])) {
            DB::table('pica_documents')
                ->where('source', 'Field Leadership')
                ->where('source_id', $id)
                ->update([
                    'target_settlement_date' => $validated['due_date'],
                    'updated_at'             => now(),
                ]);
        }

        return ResponseFormatter::success(['id' => $id], 'Risk updated successfully');
    }
}
