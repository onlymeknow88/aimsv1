<?php

namespace App\Http\Controllers\Admin\Api;

use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use App\Models\AreaLocation;
use App\Models\AreaManager;
use App\Models\Department;
use App\Models\Section;
use App\Models\User;
use App\Services\AdminActivityLogService;
use App\Services\SectionImportService;
use App\Services\SectionTemplateService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class SectionController extends Controller
{
    /**
     * API: List sections (paginated, searchable, dengan relasi department).
     */
    public function index(Request $request)
    {
        try {
            $limit  = $request->query('limit', 10);
            $search = $request->query('search', '');

            $query = Section::with([
                'department:id,name',
                'areaLocations:id,name',
                'areaManagers.user:id,name,email',
                'areaManagers.areaLocations:id,name',
            ]);

            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhereHas('department', function ($dq) use ($search) {
                            $dq->where('name', 'like', "%{$search}%");
                        });
                });
            }

            $sections = $query->orderBy('name')->paginate($limit);

            return ResponseFormatter::success($sections, 'Sections retrieved successfully');
        } catch (\Exception $e) {
            return ResponseFormatter::error('Gagal: ' . $e->getMessage(), 500);
        }
    }

    /**
     * API: Download template Excel untuk import section.
     */
    public function importTemplate(SectionTemplateService $templateService)
    {
        $spreadsheet = $templateService->generate();
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, 'Template_Import_Section.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * API: Import Section, Area Location, dan Area Manager dari file Excel.
     */
    public function import(Request $request, SectionImportService $importService)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls|max:10240',
        ]);

        try {
            $result = $importService->import($request->file('file'));

            AdminActivityLogService::log(
                action: 'import',
                resource: 'Section',
                resourceId: null,
                description: "Import data section dari Excel ({$result['rows_processed']} baris diproses)",
                newData: $result,
                request: $request,
            );

            return ResponseFormatter::success($result, 'Import section berhasil diproses.');
        } catch (ValidationException $e) {
            $errors = collect($e->errors())->flatten()->values()->all();
            return ResponseFormatter::error(
                $errors[0] ?? 'Validasi import gagal.',
                422,
                $errors
            );
        } catch (\Throwable $e) {
            return ResponseFormatter::error('Gagal memproses import: ' . $e->getMessage(), 500);
        }
    }

    /**
     * API: Master data untuk dropdown department di form section.
     */
    public function masterData()
    {
        try {
            return ResponseFormatter::success([
                'departments' => Department::orderBy('name')->get(['id', 'name']),
                'area_locations' => AreaLocation::with('sections:id,name,department_id')->orderBy('name')->get(['id', 'name', 'department_id']),
                'area_managers' => AreaManager::with(['user:id,name,email', 'areaLocations:id,name'])
                    ->get(['id', 'user_id'])
                    ->sortBy(fn($manager) => $manager->user?->name)
                    ->values(),
                'users' => User::orderBy('name')->get(['id', 'name', 'email']),
            ], 'Master data berhasil diambil.');
        } catch (\Exception $e) {
            \Log::error('Section Master Data Error: ' . $e->getMessage());
            return ResponseFormatter::error('Gagal: ' . $e->getMessage(), 500);
        }
    }

    public function storeAreaLocation(Request $request)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('area_locations', 'name')->whereNull('deleted_at'),
            ],
            'department_id' => 'required|exists:departments,id',
        ]);

        try {
            $location = AreaLocation::create($validated);

            AdminActivityLogService::log(
                action: 'create',
                resource: 'AreaLocation',
                resourceId: $location->id,
                description: "Membuat area location baru '{$location->name}'",
                newData: $location->toArray(),
                request: $request,
            );

            return ResponseFormatter::success($location, 'Area location berhasil dibuat.');
        } catch (\Exception $e) {
            return ResponseFormatter::error('Gagal membuat area location: ' . $e->getMessage(), 500);
        }
    }

    public function updateAreaLocation(Request $request, $id)
    {
        $location = AreaLocation::find($id);
        if (!$location) {
            return ResponseFormatter::error('Area location tidak ditemukan.', 404);
        }

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('area_locations', 'name')->ignore($id)->whereNull('deleted_at'),
            ],
        ]);

        $oldData = $location->toArray();

        try {
            $location->update($validated);

            AdminActivityLogService::log(
                action: 'update',
                resource: 'AreaLocation',
                resourceId: $location->id,
                description: "Memperbarui area location '{$location->name}'",
                oldData: $oldData,
                newData: $location->fresh()->toArray(),
                request: $request,
            );

            return ResponseFormatter::success($location, 'Area location berhasil diperbarui.');
        } catch (\Exception $e) {
            return ResponseFormatter::error('Gagal memperbarui area location: ' . $e->getMessage(), 500);
        }
    }

    public function storeAreaManager(Request $request)
    {
        $validated = $request->validate([
            'user_id' => [
                'required',
                'exists:users,id',
            ],
            'area_location_ids' => 'nullable|array',
            'area_location_ids.*' => 'exists:area_locations,id',
        ]);


        try {

            $manager = DB::transaction(function () use ($validated) {

                $manager = AreaManager::create([
                    'user_id' => $validated['user_id'],
                ]);

                $manager->areaLocations()->sync(
                    $validated['area_location_ids'] ?? []
                );

                if (!empty($validated['area_location_ids'])) {
                    $this->ensurePjaReviewerRole((string) $validated['user_id']);
                }

                return $manager;
            });

            $manager->load([
                'user:id,name,email',
                'areaLocations:id,name',
            ]);

            AdminActivityLogService::log(
                action: 'create',
                resource: 'AreaManager',
                resourceId: $manager->id,
                description: "Membuat area manager baru untuk user '{$manager->user?->name}'",
                newData: $manager->toArray(),
                request: $request,
            );

            return ResponseFormatter::success(
                $manager,
                'Area manager berhasil dibuat.'
            );
        } catch (\Throwable $e) {

            return ResponseFormatter::error(
                $e->getMessage(),
                500
            );
        }
    }

    public function updateAreaManager(Request $request, $id)
    {
        $manager = AreaManager::findOrFail($id);

        $validated = $request->validate([
            'user_id' => [
                'required',
                'exists:users,id',
            ],
            'area_location_ids' => 'nullable|array',
            'area_location_ids.*' => 'exists:area_locations,id',
        ]);

        $oldData = $manager->toArray();

        DB::transaction(function () use ($manager, $validated) {

            $manager->update([
                'user_id' => $validated['user_id'],
            ]);

            $manager->areaLocations()->sync(
                $validated['area_location_ids'] ?? []
            );

            if (!empty($validated['area_location_ids'])) {
                $this->ensurePjaReviewerRole((string) $validated['user_id']);
            }
        });

        $manager->load([
            'user:id,name,email',
            'areaLocations:id,name',
        ]);

        AdminActivityLogService::log(
            action: 'update',
            resource: 'AreaManager',
            resourceId: $manager->id,
            description: "Memperbarui area manager untuk user '{$manager->user?->name}'",
            oldData: $oldData,
            newData: $manager->toArray(),
            request: $request,
        );

        return ResponseFormatter::success(
            $manager,
            'Area manager berhasil diperbarui.'
        );
    }

    /**
     * Pastikan user yang ditetapkan sebagai Area Manager berlokasi memiliki role
     * `pja_reviewer` pada modul `field-leadership` secara additif (tanpa mengubah role lain).
     */
    private function ensurePjaReviewerRole(string $userId): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('aims_user_roles')) {
            return;
        }

        $roleId = DB::table('aims_roles as r')
            ->join('aims_modules as m', 'r.module_id', '=', 'm.id')
            ->where('m.slug', 'field-leadership')
            ->where('r.slug', 'pja_reviewer')
            ->value('r.id');

        if (!$roleId) {
            return;
        }

        $exists = DB::table('aims_user_roles')
            ->where('user_id', $userId)
            ->where('role_id', $roleId)
            ->exists();

        if (!$exists) {
            DB::table('aims_user_roles')->insert([
                'user_id' => $userId,
                'role_id' => $roleId,
            ]);
        }

        Cache::forget("user.{$userId}.has_module_roles.field-leadership");
    }

    /**
     * API: Create a new section.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'department_id' => 'required|exists:departments,id',
            'area_location_ids' => 'nullable|array',
            'area_location_ids.*' => 'exists:area_locations,id',
            'area_manager_ids' => 'nullable|array',
            'area_manager_ids.*' => 'exists:area_managers,id',
        ]);

        $this->validateManagerLocationLocks(
            $validated['area_manager_ids'] ?? [],
            $validated['area_location_ids'] ?? []
        );

        $this->validateLocationDepartmentLocks(
            $validated['area_location_ids'] ?? [],
            $validated['department_id']
        );

        try {
            $section = Section::create([
                'name' => $validated['name'],
                'department_id' => $validated['department_id'],
            ]);
            $section->areaLocations()->sync($validated['area_location_ids'] ?? []);
            $this->syncLocationDepartments($validated['area_location_ids'] ?? [], $validated['department_id']);
            $section->areaManagers()->sync($validated['area_manager_ids'] ?? []);
            $section->load(['department:id,name', 'areaLocations:id,name', 'areaManagers.user:id,name,email']);

            AdminActivityLogService::log(
                action: 'create',
                resource: 'Section',
                resourceId: $section->id,
                description: "Membuat section baru '{$section->name}'",
                newData: $section->toArray(),
                request: $request,
            );

            return ResponseFormatter::success($section, 'Section berhasil dibuat.');
        } catch (\Exception $e) {
            return ResponseFormatter::error('Gagal membuat section: ' . $e->getMessage(), 500);
        }
    }

    /**
     * API: Update an existing section.
     */
    public function update(Request $request, $id)
    {
        $section = Section::find($id);
        if (!$section) {
            return ResponseFormatter::error('Section tidak ditemukan.', 404);
        }

        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'department_id' => 'required|exists:departments,id',
            'area_location_ids' => 'nullable|array',
            'area_location_ids.*' => 'exists:area_locations,id',
            'area_manager_ids' => 'nullable|array',
            'area_manager_ids.*' => 'exists:area_managers,id',
        ]);

        $this->validateManagerLocationLocks(
            $validated['area_manager_ids'] ?? [],
            $validated['area_location_ids'] ?? []
        );

        $this->validateLocationDepartmentLocks(
            $validated['area_location_ids'] ?? [],
            $validated['department_id'],
            $id
        );

        $oldData = $section->toArray();

        try {
            $section->update([
                'name' => $validated['name'],
                'department_id' => $validated['department_id'],
            ]);
            $section->areaLocations()->sync($validated['area_location_ids'] ?? []);
            $this->syncLocationDepartments($validated['area_location_ids'] ?? [], $validated['department_id']);
            $section->areaManagers()->sync($validated['area_manager_ids'] ?? []);
            $section->load(['department:id,name', 'areaLocations:id,name', 'areaManagers.user:id,name,email']);

            AdminActivityLogService::log(
                action: 'update',
                resource: 'Section',
                resourceId: $section->id,
                description: "Memperbarui section '{$section->name}'",
                oldData: $oldData,
                newData: $section->toArray(),
                request: $request,
            );

            return ResponseFormatter::success($section, 'Section berhasil diperbarui.');
        } catch (\Exception $e) {
            return ResponseFormatter::error('Gagal memperbarui section: ' . $e->getMessage(), 500);
        }
    }

    /**
     * API: Delete (soft delete) a section.
     */
    public function destroy(Request $request, $id)
    {
        $section = Section::find($id);
        if (!$section) {
            return ResponseFormatter::error('Section tidak ditemukan.', 404);
        }

        $oldData = $section->toArray();

        try {
            $section->delete(); // soft delete karena tabel punya deleted_at

            AdminActivityLogService::log(
                action: 'delete',
                resource: 'Section',
                resourceId: (string) $id,
                description: "Menghapus section '{$oldData['name']}'",
                oldData: $oldData,
                request: $request,
            );

            return ResponseFormatter::success(null, 'Section berhasil dihapus.');
        } catch (\Exception $e) {
            return ResponseFormatter::error('Gagal menghapus section: ' . $e->getMessage(), 500);
        }
    }

    private function validateManagerLocationLocks(array $managerIds, array $locationIds)
    {
        if (empty($managerIds)) {
            return;
        }

        $selectedLocationIds = collect($locationIds)->map(fn($id) => (string) $id);

        $invalidManagers = AreaManager::with('areaLocations:id')
            ->whereIn('id', $managerIds)
            ->get()
            ->filter(function ($manager) use ($selectedLocationIds) {

                $managerLocations = $manager->areaLocations
                    ->pluck('id')
                    ->map(fn($id) => (string)$id);

                // Manager tidak punya lokasi sama sekali
                if ($managerLocations->isEmpty()) {
                    return true;
                }

                // Minimal ada 1 lokasi yang sama
                return $managerLocations
                    ->intersect($selectedLocationIds)
                    ->isEmpty();
            });

        if ($invalidManagers->isNotEmpty()) {

            throw ValidationException::withMessages([
                'area_manager_ids' =>
                'Area Manager tidak memiliki Area Location yang sesuai.'
            ]);
        }
    }

    private function validateLocationDepartmentLocks(array $locationIds, $departmentId, $sectionId = null)
    {
        if (empty($locationIds)) {
            return;
        }

        $invalidLocations = DB::table('section_area_locations')
            ->join('sections', 'section_area_locations.section_id', '=', 'sections.id')
            ->whereIn('section_area_locations.area_location_id', $locationIds)
            ->where('sections.department_id', '!=', $departmentId);

        if ($sectionId) {
            $invalidLocations->where('sections.id', '!=', $sectionId);
        }

        $invalidByDeptColumn = DB::table('area_locations')
            ->whereIn('id', $locationIds)
            ->whereNotNull('department_id')
            ->where('department_id', '!=', $departmentId)
            ->whereNull('deleted_at')
            ->exists();

        if ($invalidByDeptColumn || $invalidLocations->exists()) {
            throw ValidationException::withMessages([
                'area_location_ids' => 'Salah satu Area Location yang Anda pilih sudah terikat pada Departemen lain.'
            ]);
        }
    }

    private function syncLocationDepartments(array $locationIds, string $departmentId): void
    {
        if (empty($locationIds)) {
            return;
        }

        AreaLocation::whereIn('id', $locationIds)
            ->whereNull('department_id')
            ->update(['department_id' => $departmentId]);
    }

    public function destroyAreaManager(Request $request, $id)
    {
        $manager = AreaManager::findOrFail($id);
        $oldData = $manager->toArray();

        DB::transaction(function () use ($manager) {

            // hapus semua relasi lokasi
            $manager->areaLocations()->detach();

            // hapus relasi section
            $manager->sections()->detach();

            // soft delete manager
            $manager->delete();
        });

        AdminActivityLogService::log(
            action: 'delete',
            resource: 'AreaManager',
            resourceId: (string) $id,
            description: "Menghapus area manager ID: {$id}",
            oldData: $oldData,
            request: $request,
        );

        return ResponseFormatter::success(
            null,
            'Area Manager berhasil dihapus.'
        );
    }
    public function destroyAreaLocation(Request $request, $id)
    {
        $location = AreaLocation::findOrFail($id);
        $oldData = $location->toArray();

        if (
            $location->sections()->exists() ||
            $location->areaManagers()->exists()
        ) {
            return ResponseFormatter::error(
                'Area Location masih digunakan oleh Section atau Area Manager.',
                422
            );
        }

        $location->delete();

        AdminActivityLogService::log(
            action: 'delete',
            resource: 'AreaLocation',
            resourceId: (string) $id,
            description: "Menghapus area location '{$oldData['name']}'",
            oldData: $oldData,
            request: $request,
        );

        return ResponseFormatter::success(
            null,
            'Area Location berhasil dihapus.'
        );
    }
}
