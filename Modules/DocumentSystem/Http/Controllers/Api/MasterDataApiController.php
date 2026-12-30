<?php

namespace Modules\DocumentSystem\Http\Controllers\Api;

use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use App\Models\AreaManager;
use App\Models\BusinessProcess;
use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Services\UserActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\DocumentSystem\Entities\Category;
use Modules\DocumentSystem\Entities\Mapping;
use Modules\DocumentSystem\Entities\Module;
use Modules\DocumentSystem\Entities\Document;
use Modules\DocumentSystem\Entities\JsaDocument;
use Modules\DocumentSystem\Entities\PtwDocument;

class MasterDataApiController extends Controller
{
    /**
     * Fetch companies (semua entitas Internal / CCOW untuk Document System).
     * Dinamis mengikuti konfigurasi tipe dan kode di backoffice tanpa hardcode kode statis.
     */
    public function getCompanies()
    {
        $knownCcowCodes = ['AMI', 'MAC', 'LAC', 'LHC', 'JAC', 'KC', 'KAC', 'SBC', 'SAC', 'RC', 'RAC', 'PC', 'PAC', 'AMC'];

        $companies = Company::select('id', 'company_name', 'document_code', 'type')
            ->whereNull('deleted_at')
            ->where(function ($q) use ($knownCcowCodes) {
                $q->whereIn(DB::raw('LOWER(COALESCE(type, ""))'), ['internal', 'ccow'])
                  ->orWhereIn('document_code', $knownCcowCodes)
                  ->orWhereNull('type')
                  ->orWhere('type', '');
            })
            ->whereNotIn(DB::raw('LOWER(COALESCE(type, ""))'), [
                'contractor',
                'subcontractor',
                'sub-contractor',
                'subsubcontractor',
            ])
            ->get()
            ->sortByDesc(function ($c) {
                // Prioritaskan entitas yang memiliki dokumen aktif jika ada duplikasi nama
                return DB::table('document_system_documents')->where('company_id', $c->id)->count();
            })
            ->unique('company_name')
            ->sortBy('company_name')
            ->map(function ($c) {
                $c->code = $c->document_code ?: 'MAC';
                return $c;
            })
            ->values();

        return ResponseFormatter::success($companies, 'Companies retrieved successfully');
    }

    /**
     * Fetch departments.
     */
    public function getDepartments()
    {
        return ResponseFormatter::success(
            Department::select('id', 'name')->orderBy('name')->get(),
            'Departments retrieved successfully'
        );
    }

    /**
     * Fetch business processes.
     */
    public function getBusinessProcesses()
    {
        return ResponseFormatter::success(
            BusinessProcess::select('id', 'name', 'code', 'document_code')->orderBy('name')->get(),
            'Business processes retrieved successfully'
        );
    }

    /**
     * Fetch employee/area managers.
     */
    public function getPjs()
    {
        $managers = AreaManager::query()
            ->with('user')
            ->get()
            ->map(function ($mgr) {
                return [
                    'id'    => $mgr->id,
                    'user_id' => $mgr->user_id,
                    'name'  => $mgr->user->name ?? 'Unknown',
                    'email' => $mgr->user->email ?? '',
                ];
            })
            ->unique('user_id')   // <- deduplikasi: satu user hanya muncul sekali
            ->map(function ($mgr) {
                // Kembalikan format tanpa user_id agar konsisten
                return [
                    'id'    => $mgr['id'],
                    'name'  => $mgr['name'],
                    'email' => $mgr['email'],
                ];
            })
            ->values();

        return ResponseFormatter::success($managers, 'PJs retrieved successfully');
    }

    /**
     * Fetch modules sorted sequentially with search and pagination support.
     */
    public function getModules(Request $request)
    {
        $search = $request->query('search');
        $query = Module::select('id', 'name', 'index', 'has_document_number', 'is_active');

        if (DB::getDriverName() !== 'sqlite') {
            $query->orderByRaw('CAST(SUBSTRING_INDEX(document_system_modules.index, ".", 1) AS UNSIGNED) ASC');
        }
        $query->orderBy('index', 'asc');

        if ($request->boolean('active_only')) {
            $query->where('is_active', true);
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('index', 'like', "%{$search}%");
            });
        }

        if ($request->has('page') || $request->has('limit')) {
            $limit = $request->query('limit', 10);
            $modules = $query->paginate($limit);
        } else {
            $modules = $query->get();
        }

        return ResponseFormatter::success($modules, 'Modules retrieved successfully');
    }

    /**
     * Store a newly created module.
     */
    public function storeModule(Request $request)
    {
        $request->validate([
            'name'                => 'required|string|max:255',
            'index'               => 'nullable|string|max:50',
            'has_document_number' => 'boolean',
            'is_active'           => 'boolean',
        ]);

        $module = Module::create([
            'name'                => $request->name,
            'index'               => $request->index,
            'has_document_number' => $request->boolean('has_document_number', true),
            'is_active'           => $request->boolean('is_active', true),
        ]);

        UserActivityLogService::log(
            module: 'document_system',
            action: 'create',
            resource: 'DocModule',
            resourceId: $module->id,
            description: "Membuat module dokumen baru '{$module->name}'",
            newData: $module->toArray(),
            request: $request,
        );

        return ResponseFormatter::success($module, 'Module created successfully');
    }

    /**
     * Update an existing module.
     */
    public function updateModule(Request $request, $id)
    {
        $module = Module::findOrFail($id);

        $request->validate([
            'name'                => 'required|string|max:255',
            'index'               => 'nullable|string|max:50',
            'has_document_number' => 'boolean',
            'is_active'           => 'boolean',
        ]);

        $oldData = $module->toArray();

        $module->update([
            'name'                => $request->name,
            'index'               => $request->index,
            'has_document_number' => $request->boolean('has_document_number', true),
            'is_active'           => $request->boolean('is_active', true),
        ]);

        UserActivityLogService::log(
            module: 'document_system',
            action: 'update',
            resource: 'DocModule',
            resourceId: $module->id,
            description: "Memperbarui module dokumen '{$module->name}'",
            oldData: $oldData,
            newData: $module->fresh()->toArray(),
            request: $request,
        );

        return ResponseFormatter::success($module, 'Module updated successfully');
    }

    /**
     * Delete a module.
     */
    public function deleteModule($id)
    {
        $module = Module::findOrFail($id);
        $oldData = $module->toArray();
        $module->delete();

        UserActivityLogService::log(
            module: 'document_system',
            action: 'delete',
            resource: 'DocModule',
            resourceId: (string) $id,
            description: "Menghapus module dokumen '{$oldData['name']}'",
            oldData: $oldData,
        );

        return ResponseFormatter::success(null, 'Module deleted successfully');
    }

    /**
     * Fetch categories with search and pagination support.
     */
    public function getCategories(Request $request)
    {
        $search = $request->query('search');
        $moduleId = $request->query('module_id');
        
        $query = Category::select('id', 'module_id', 'name', 'index', 'pj_source', 'is_active')
            ->with('module:id,name,index,has_document_number,is_active')
            ->withCount('mappings');

        if (DB::getDriverName() !== 'sqlite') {
            $query->orderByRaw('CAST(SUBSTRING_INDEX(document_system_categories.index, ".", 1) AS UNSIGNED) ASC')
                ->orderByRaw('CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(document_system_categories.index, ".", 2), ".", -1) AS UNSIGNED) ASC');
        }
        $query->orderBy('index', 'asc');

        if ($request->boolean('active_only')) {
            $query->where('is_active', true);
        }

        if ($moduleId) {
            $query->where('module_id', $moduleId);
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('index', 'like', "%{$search}%")
                  ->orWhereHas('module', function ($mq) use ($search) {
                      $mq->where('name', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->has('page') || $request->has('limit')) {
            $limit = $request->query('limit', 10);
            $categories = $query->paginate($limit);
        } else {
            $categories = $query->get();
        }

        return ResponseFormatter::success($categories, 'Categories retrieved successfully');
    }

    /**
     * Store a newly created category.
     */
    public function storeCategory(Request $request)
    {
        $request->validate([
            'module_id' => 'required|exists:document_system_modules,id',
            'name'      => 'required|string|max:255',
            'index'     => 'required|string|max:50',
            'pj_source' => 'nullable|string|in:default,department_employees',
            'is_active' => 'boolean',
        ]);

        $category = Category::create([
            'module_id' => $request->module_id,
            'name'      => $request->name,
            'index'     => $request->index,
            'pj_source' => $request->input('pj_source', 'default'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        UserActivityLogService::log(
            module: 'document_system',
            action: 'create',
            resource: 'DocCategory',
            resourceId: $category->id,
            description: "Membuat kategori dokumen baru '{$category->name}'",
            newData: $category->toArray(),
            request: $request,
        );

        return ResponseFormatter::success($category, 'Category created successfully');
    }

    /**
     * Update an existing category.
     */
    public function updateCategory(Request $request, $id)
    {
        $category = Category::findOrFail($id);

        $request->validate([
            'module_id' => 'required|exists:document_system_modules,id',
            'name'      => 'required|string|max:255',
            'index'     => 'required|string|max:50',
            'pj_source' => 'nullable|string|in:default,department_employees',
            'is_active' => 'boolean',
        ]);

        $oldData = $category->toArray();

        $category->update([
            'module_id' => $request->module_id,
            'name'      => $request->name,
            'index'     => $request->index,
            'pj_source' => $request->input('pj_source', $category->pj_source ?? 'default'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        UserActivityLogService::log(
            module: 'document_system',
            action: 'update',
            resource: 'DocCategory',
            resourceId: $category->id,
            description: "Memperbarui kategori dokumen '{$category->name}'",
            oldData: $oldData,
            newData: $category->fresh()->toArray(),
            request: $request,
        );

        return ResponseFormatter::success($category, 'Category updated successfully');
    }

    /**
     * Delete a category.
     */
    public function deleteCategory($id)
    {
        $category = Category::findOrFail($id);
        $oldData = $category->toArray();
        $category->delete();

        UserActivityLogService::log(
            module: 'document_system',
            action: 'delete',
            resource: 'DocCategory',
            resourceId: (string) $id,
            description: "Menghapus kategori dokumen '{$oldData['name']}'",
            oldData: $oldData,
        );

        return ResponseFormatter::success(null, 'Category deleted successfully');
    }

    /**
     * Fetch mappings with search and pagination support.
     */
    public function getMappings(Request $request)
    {
        $search         = $request->query('search');
        $categoryId     = $request->query('category_id');
        $filterName     = $request->query('filter_name');
        $filterCategory = $request->query('filter_category');
        $filterModule   = $request->query('filter_module');

        $query = Mapping::select('id', 'category_id', 'name', 'index', 'is_active')
            ->with(['category:id,module_id,name,index,pj_source,is_active', 'category.module:id,name,index,has_document_number,is_active']);

        if (DB::getDriverName() !== 'sqlite') {
            $query->orderByRaw('CAST(SUBSTRING_INDEX(document_system_mappings.index, ".", 1) AS UNSIGNED) ASC')
                ->orderByRaw('CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(document_system_mappings.index, ".", 2), ".", -1) AS UNSIGNED) ASC')
                ->orderByRaw('CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(document_system_mappings.index, ".", 3), ".", -1) AS UNSIGNED) ASC');
        }
        $query->orderBy('index', 'asc');

        if ($request->boolean('active_only')) {
            $query->where('is_active', true);
        }

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('index', 'like', "%{$search}%")
                  ->orWhereHas('category', function ($cq) use ($search) {
                      $cq->where('name', 'like', "%{$search}%")
                        ->orWhereHas('module', function ($mq) use ($search) {
                            $mq->where('name', 'like', "%{$search}%");
                        });
                  });
            });
        }

        // Column-level filters (header filter inputs)
        if (!empty($filterName)) {
            $query->where('name', 'like', "%{$filterName}%");
        }

        if (!empty($filterCategory)) {
            $query->whereHas('category', function ($cq) use ($filterCategory) {
                $cq->where('name', 'like', "%{$filterCategory}%");
            });
        }

        if (!empty($filterModule)) {
            $query->whereHas('category.module', function ($mq) use ($filterModule) {
                $mq->where('name', 'like', "%{$filterModule}%");
            });
        }

        if ($request->has('page') || $request->has('limit')) {
            $limit = $request->query('limit', 10);
            $mappings = $query->paginate($limit);
        } else {
            $mappings = $query->get();
        }

        return ResponseFormatter::success($mappings, 'Mappings retrieved successfully');
    }

    /**
     * Store a newly created mapping.
     */
    public function storeMapping(Request $request)
    {
        $request->validate([
            'category_id' => 'required|exists:document_system_categories,id',
            'name'        => 'required|string|max:255',
            'index'       => 'required|string|max:50',
            'is_active'   => 'boolean',
        ]);

        $mapping = Mapping::create([
            'category_id' => $request->category_id,
            'name'        => $request->name,
            'index'       => $request->index,
            'is_active'   => $request->boolean('is_active', true),
        ]);

        UserActivityLogService::log(
            module: 'document_system',
            action: 'create',
            resource: 'DocMapping',
            resourceId: $mapping->id,
            description: "Membuat mapping dokumen baru '{$mapping->name}'",
            newData: $mapping->toArray(),
            request: $request,
        );

        return ResponseFormatter::success($mapping, 'Mapping created successfully');
    }

    /**
     * Update an existing mapping.
     */
    public function updateMapping(Request $request, $id)
    {
        $mapping = Mapping::findOrFail($id);

        $request->validate([
            'category_id' => 'required|exists:document_system_categories,id',
            'name'        => 'required|string|max:255',
            'index'       => 'required|string|max:50',
            'is_active'   => 'boolean',
        ]);

        $oldData = $mapping->toArray();

        $mapping->update([
            'category_id' => $request->category_id,
            'name'        => $request->name,
            'index'       => $request->index,
            'is_active'   => $request->boolean('is_active', true),
        ]);

        UserActivityLogService::log(
            module: 'document_system',
            action: 'update',
            resource: 'DocMapping',
            resourceId: $mapping->id,
            description: "Memperbarui mapping dokumen '{$mapping->name}'",
            oldData: $oldData,
            newData: $mapping->fresh()->toArray(),
            request: $request,
        );

        return ResponseFormatter::success($mapping, 'Mapping updated successfully');
    }

    /**
     * Delete a mapping.
     */
    public function deleteMapping($id)
    {
        $mapping = Mapping::findOrFail($id);
        $oldData = $mapping->toArray();
        $mapping->delete();

        UserActivityLogService::log(
            module: 'document_system',
            action: 'delete',
            resource: 'DocMapping',
            resourceId: (string) $id,
            description: "Menghapus mapping dokumen '{$oldData['name']}'",
            oldData: $oldData,
        );

        return ResponseFormatter::success(null, 'Mapping deleted successfully');
    }

    /**
     * Fetch PJ (area manager) of the selected department via head_id relation to user.
     */
    public function getPjsByDepartment(Request $request)
    {
        $mode = $request->query('mode');
        $companyId = $request->query('company_id');
        $categoryId = $request->query('category_id');
        $departmentId = $request->query('department_id');

        // 1. Mode Kebijakan: Penanggung Jawab diambil dari KTT (user_id) pada Company terpilih
        if ($mode === 'ktt') {
            if (!$companyId) {
                return ResponseFormatter::success([], 'Company belum dipilih');
            }

            $company = Company::with('manager')->find($companyId);
            if (!$company || !$company->manager) {
                return ResponseFormatter::success([], 'KTT belum diset pada Company terpilih');
            }

            $kttUser = $company->manager;
            $mgr = AreaManager::firstOrCreate(['user_id' => $kttUser->id]);

            return ResponseFormatter::success([
                [
                    'id'      => $mgr->id,
                    'user_id' => $kttUser->id,
                    'name'    => $kttUser->name ?? 'Unknown',
                    'email'   => $kttUser->email ?? '',
                ]
            ], 'KTT retrieved successfully');
        }

        // 2. Mode Category (mis. TMP): Penanggung Jawab diambil dari daftar karyawan Department terpilih
        $isDeptEmployeesMode = $mode === 'department_employees';
        if (!$isDeptEmployeesMode && $categoryId) {
            $category = Category::select('id', 'pj_source')->find($categoryId);
            $isDeptEmployeesMode = ($category?->pj_source === 'department_employees');
        }

        if ($isDeptEmployeesMode) {
            if (!$departmentId) {
                return ResponseFormatter::success([], 'Department belum dipilih');
            }

            $employees = Employee::with('user')
                ->where('department_id', $departmentId)
                ->whereNotNull('user_id')
                ->orderBy('name', 'asc')
                ->get()
                ->filter(fn($emp) => $emp->user !== null)
                ->values();

            $existingMgrs = AreaManager::whereIn('user_id', $employees->pluck('user_id')->all())
                ->pluck('id', 'user_id');

            $managers = $employees->map(function ($emp) use ($existingMgrs) {
                $email = $emp->user->email ?? '';
                $userId = (string) $emp->user_id;
                return [
                    'id'      => (string) ($existingMgrs[$userId] ?? $userId),
                    'user_id' => $userId,
                    'name'    => $email ? "{$emp->name} ({$email})" : $emp->name,
                    'email'   => $email,
                ];
            })->values();

            return ResponseFormatter::success($managers, 'Department PJs retrieved successfully');
        }

        // 3. Default: Cari penanggung jawab dari BusinessProcess dahulu, lalu fallback ke Department
        $id = $request->query('business_process_id') ?: $departmentId;

        if (!$id) {
            return ResponseFormatter::success([], 'No business process or department selected');
        }

        $entity = BusinessProcess::with('head')->find($id) ?? Department::with('head')->find($id);
        if (!$entity || !$entity->head) {
            return ResponseFormatter::success([], 'Penanggung jawab tidak ditemukan');
        }

        $headUser = $entity->head;

        $mgr = AreaManager::where('user_id', $headUser->user_id)->first();
        if (!$mgr) {
            $mgr = AreaManager::create([
                'user_id' => $headUser->user_id,
            ]);
        }

        $managers = [
            [
                'id'    => $mgr->id,
                'name'  => $headUser->name ?? 'Unknown',
                'email' => $headUser->user->email ?? '',
            ]
        ];

        return ResponseFormatter::success($managers, 'PJs retrieved successfully');
    }

    /**
     * Fetch employees filtered by department (dan optional company).
     * Mengembalikan daftar karyawan departemen lengkap dengan email terverifikasi untuk notifikasi review.
     */
    public function getEmployees(Request $request)
    {
        $companyId    = $request->query('company_id');
        $departmentId = $request->query('department_id');

        $query = \App\Models\Employee::with(['user', 'department', 'company']);

        if ($request->filled('department_id')) {
            $query->where('department_id', $departmentId);
        }

        if ($request->filled('company_id')) {
            $query->where('company_id', $companyId);
        }

        $list = $query->orderBy('name', 'asc')->get();

        $employees = $list->map(function ($emp) {
            $email = $emp->user->email ?? '';
            $deptName = $emp->department->name ?? '';
            $companyName = $emp->company->company_name ?? '';
            return [
                'id'            => $email ?: (string) $emp->user_id,
                'user_id'       => (string) $emp->user_id,
                'name'          => $email ? "{$emp->name} ({$email})" . ($deptName ? " — {$deptName}" : "") : ($emp->name ?: 'Unknown'),
                'employee_name' => $emp->name,
                'email'         => $email,
                'department'    => $deptName ?: '-',
                'company'       => $companyName ?: '-',
            ];
        })->filter(fn($e) => !empty($e['email']))->values();

        return ResponseFormatter::success($employees, 'Employees retrieved successfully');
    }

    /**
     * Get dashboard stats and department trends.
     */
    public function getDashboardStats()
    {
        $stats = [
            'active_docs'   => Document::where('status', '5')->count(),
            'ongoing_docs'  => Document::whereIn('status', ['1', '3', '4', '6'])->count(),
            'draft_docs'    => Document::where('status', '2')->count(),
            'obsolete_docs' => Document::where('is_obsolate', true)
                ->whereIn('id', function($q) {
                    $q->select('id')
                      ->from('document_system_documents')
                      ->whereIn(DB::raw('(document_number, revision)'), function($sub) {
                          $sub->select('document_number', DB::raw('MAX(revision)'))
                              ->from('document_system_documents')
                              ->where('is_obsolate', true)
                              ->groupBy('document_number');
                      });
                })->count(),
            'jsa_active'    => JsaDocument::where('status', '5')->count(),
            'ptw_active'    => PtwDocument::where('status', '5')->count(),
        ];

        // Fetch only business processes that have at least one document in the system
        $activeDepartmentIds = Document::select('business_process_id')
            ->distinct()
            ->whereNotNull('business_process_id')
            ->pluck('business_process_id');

        $departments = BusinessProcess::select('id', 'name', 'code', 'document_code')
            ->whereIn('id', $activeDepartmentIds)
            ->get();
            
        $departmentsData = [];

        foreach ($departments as $dept) {
            $docs = Document::where('business_process_id', $dept->id)->get();
            
            $totalArray = array_fill(0, 12, 0);
            $activeArray = array_fill(0, 12, 0);
            $expiredArray = array_fill(0, 12, 0);

            foreach ($docs as $doc) {
                if ($doc->doc_created) {
                    $month = intval(\Carbon\Carbon::parse($doc->doc_created)->format('m')) - 1;
                    if ($month >= 0 && $month < 12) {
                        $totalArray[$month]++;
                        if ($doc->status == '5') {
                            $activeArray[$month]++;
                        } elseif ($doc->status == '7' || $doc->status == '8' || $doc->is_obsolate) {
                            $expiredArray[$month]++;
                        }
                    }
                }
            }

            $departmentsData[] = [
                'name'               => $dept->name,
                'company_code'       => $dept->company->document_code ?? '',
                'total'              => array_values($totalArray),
                'active'             => array_values($activeArray),
                'expired'            => array_values($expiredArray),
            ];
        }

        // ── Chart: dokumen per department × document_level (SOP/TS/WIN/FORM) ──
        // UAT P2-12: MEMO dikecualikan (wewenang KTT), urutan SOP, TS, WIN, FORM
        $docLevels = DB::table('document_system_documents')
            ->select('document_level')
            ->distinct()
            ->whereNotNull('document_level')
            ->whereNotIn('document_level', ['MEMO'])
            ->pluck('document_level');
        $preferredOrder = ['SOP', 'TS', 'WIN', 'FORM'];
        $docLevels = $docLevels->sortBy(function ($level) use ($preferredOrder) {
            $idx = array_search($level, $preferredOrder);
            return $idx === false ? 99 : $idx;
        })->values();

        $ccowCol = \Illuminate\Support\Facades\Schema::hasColumn('companies', 'ccow_id') ? 'ccow_id' : 'parent_company_id';
        $knownCcows = ['AMI', 'MAC', 'LAC', 'JUC', 'KAC', 'SBC', 'RAC'];

        // Query aggregate: hitung total, update (active=5), tidak update per bp × ccow × document_level
        $rawBpCounts = DB::table('document_system_documents as d')
            ->join('companies as c', 'd.company_id', '=', 'c.id')
            ->leftJoin('companies as ccow', "c.{$ccowCol}", '=', 'ccow.id')
            ->select(
                'd.business_process_id',
                DB::raw('COALESCE(ccow.document_code, c.document_code) as ccow_code'),
                'd.document_level',
                DB::raw('COUNT(*) as total'),
                DB::raw("SUM(CASE WHEN d.status = '5' THEN 1 ELSE 0 END) as update_count"),
                DB::raw("SUM(CASE WHEN d.status IN ('7','8') OR d.is_obsolate = 1 THEN 1 ELSE 0 END) as tidak_update_count")
            )
            ->whereNotNull('d.business_process_id')
            ->whereNotNull('d.document_level')
            ->whereNotIn('d.document_level', ['MEMO'])
            ->whereNull('c.deleted_at')
            ->where(function ($q) {
                $q->where('c.company_name', 'not like', '%pari%')
                  ->whereNotIn('c.document_code', ['PC', 'PAC', 'AMC']);
            })
            ->groupBy('d.business_process_id', 'ccow_code', 'd.document_level')
            ->get()
            ->groupBy('business_process_id');

        // Bangun data chart per departemen / bisnis proses dengan breakdown CCOW
        $deptModuleChartData = [];
        foreach ($departments->sortBy('name') as $dept) {
            $rows = $rawBpCounts->get($dept->id, collect());
            if ($rows->isEmpty()) {
                continue;
            }

            $levelData = [];
            $deptTotal = 0;
            foreach ($docLevels as $level) {
                $lvlRows     = $rows->where('document_level', $level);
                $total       = (int) $lvlRows->sum('total');
                $updateCount = (int) $lvlRows->sum('update_count');
                $tidakUpdate = (int) $lvlRows->sum('tidak_update_count');
                $pctUpdate   = $total > 0 ? round(($updateCount / $total) * 100, 1) : 0;
                $deptTotal  += $total;

                $levelData[$level] = [
                    'total'        => $total,
                    'update'       => $updateCount,
                    'tidak_update' => $tidakUpdate,
                    'pct_update'   => $pctUpdate,
                ];
            }

            $ccowLevels = [];
            $ccowTotals = [];
            foreach ($knownCcows as $ccowCode) {
                $cRows = $rows->filter(function ($r) use ($ccowCode) {
                    $c = strtoupper(trim($r->ccow_code ?? ''));
                    if ($c === 'JAC') $c = 'JUC';
                    return $c === $ccowCode;
                });

                $cLvlData = [];
                $cTot     = 0;
                foreach ($docLevels as $level) {
                    $lvlRow      = $cRows->firstWhere('document_level', $level);
                    $tot         = $lvlRow ? (int) $lvlRow->total              : 0;
                    $upd         = $lvlRow ? (int) $lvlRow->update_count       : 0;
                    $tUpd        = $lvlRow ? (int) $lvlRow->tidak_update_count : 0;
                    $pct         = $tot > 0 ? round(($upd / $tot) * 100, 1)    : 0;
                    $cTot       += $tot;

                    $cLvlData[$level] = [
                        'total'        => $tot,
                        'update'       => $upd,
                        'tidak_update' => $tUpd,
                        'pct_update'   => $pct,
                    ];
                }
                $ccowLevels[$ccowCode] = $cLvlData;
                $ccowTotals[$ccowCode] = $cTot;
            }

            $deptModuleChartData[] = [
                'id'           => $dept->id,
                'department'   => $dept->name,
                'company_code' => $dept->code ?? '',
                'total'        => $deptTotal,
                'levels'       => $levelData,
                'ccow_levels'  => $ccowLevels,
                'ccow_totals'  => $ccowTotals,
            ];
        }

        // ── Chart: dokumen per CCOW × document_level (SOP/TS/WIN/FORM) ──
        $ccowCol = \Illuminate\Support\Facades\Schema::hasColumn('companies', 'ccow_id') ? 'ccow_id' : 'parent_company_id';

        $rawCcowCounts = DB::table('document_system_documents as d')
            ->join('companies as c', 'd.company_id', '=', 'c.id')
            ->leftJoin('companies as ccow', "c.{$ccowCol}", '=', 'ccow.id')
            ->select(
                DB::raw('COALESCE(ccow.id, c.id) as ccow_id'),
                DB::raw('COALESCE(ccow.company_name, c.company_name) as ccow_name'),
                DB::raw('COALESCE(ccow.document_code, c.document_code) as ccow_code'),
                'd.document_level',
                DB::raw('COUNT(*) as total'),
                DB::raw("SUM(CASE WHEN d.status = '5' THEN 1 ELSE 0 END) as update_count"),
                DB::raw("SUM(CASE WHEN d.status IN ('7','8') OR d.is_obsolate = 1 THEN 1 ELSE 0 END) as tidak_update_count")
            )
            ->whereNull('c.deleted_at')
            ->where(function ($q) {
                $q->where('c.company_name', 'not like', '%pari%')
                  ->whereNotIn('c.document_code', ['PC', 'PAC', 'AMC']);
            })
            ->whereNotNull('d.document_level')
            ->whereNotIn('d.document_level', ['MEMO'])
            ->groupBy('ccow_id', 'ccow_name', 'ccow_code', 'd.document_level')
            ->get()
            ->groupBy('ccow_id');

        $ccowList = DB::table('document_system_documents as d')
            ->join('companies as c', 'd.company_id', '=', 'c.id')
            ->leftJoin('companies as ccow', "c.{$ccowCol}", '=', 'ccow.id')
            ->select(
                DB::raw('COALESCE(ccow.id, c.id) as id'),
                DB::raw('COALESCE(ccow.company_name, c.company_name) as company_name'),
                DB::raw('COALESCE(ccow.document_code, c.document_code) as document_code')
            )
            ->whereNull('c.deleted_at')
            ->where(function ($q) {
                $q->where('c.company_name', 'not like', '%pari%')
                  ->whereNotIn('c.document_code', ['PC', 'PAC', 'AMC']);
            })
            ->distinct()
            ->get();

        $ccowChartData = [];
        foreach ($ccowList as $ccow) {
            $code = strtoupper(trim($ccow->document_code ?? ''));
            // Exclude Pari Coal dan AMC dari chart CCOW
            if (stripos($ccow->company_name, 'pari') !== false || in_array($code, ['PC', 'PAC', 'AMC'])) {
                continue;
            }
            if ($code === 'JAC') {
                $code = 'JUC';
            }

            $ccowRows = $rawCcowCounts->get($ccow->id, collect());
            $byLevel  = $ccowRows->keyBy('document_level');

            $levelData       = [];
            $ccowTotal       = 0;
            $ccowUpdate      = 0;
            $ccowTidakUpdate = 0;

            foreach ($docLevels as $level) {
                $row         = $byLevel->get($level);
                $total       = $row ? (int) $row->total             : 0;
                $updateCount = $row ? (int) $row->update_count      : 0;
                $tidakUpdate = $row ? (int) $row->tidak_update_count : 0;
                $pctUpdate   = $total > 0 ? round(($updateCount / $total) * 100, 1) : 0;

                $ccowTotal       += $total;
                $ccowUpdate      += $updateCount;
                $ccowTidakUpdate += $tidakUpdate;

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
                'total'        => $ccowTotal,
                'update'       => $ccowUpdate,
                'tidak_update' => $ccowTidakUpdate,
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
            'stats'             => $stats,
            'departments'       => $departmentsData,         // backward compat
            'doc_levels'        => $docLevels->toArray(),    // list document_level untuk label X-axis
            'dept_module_chart' => $deptModuleChartData,     // data chart per dept × document_level
            'ccow_chart'        => $ccowChartData,           // data chart per CCOW × document_level
        ], 'Dashboard statistics retrieved successfully');
    }
}
