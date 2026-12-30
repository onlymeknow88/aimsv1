<?php

namespace App\Http\Controllers\Admin\Api;

use App\Http\Controllers\Controller;
use App\Helpers\ResponseFormatter;
use App\Models\User;
use App\Models\Employee;
use App\Models\Company;
use App\Models\Department;
use App\Services\AdminActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    /**
     * API: List all users with relations.
     */
    public function index(Request $request)
    {
        try {
            $limit  = $request->query('limit', 10);
            $search = $request->query('search', '');
            $peran  = $request->query('peran', '');
            $role   = $request->query('role', '') ?: $request->query('role_id', '');

            $query = User::with([
                'employee.company',
                'employee.department',
                'documentRoles',
            ]);

            if (!empty($search)) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhereHas('employee', function ($eq) use ($search) {
                          $eq->where('position', 'like', "%{$search}%")
                             ->orWhere('number', 'like', "%{$search}%");
                      });
                });
            }

            if (!empty($peran)) {
                $query->whereHas('employee', function ($eq) use ($peran) {
                    $eq->where('peran', $peran);
                });
            }

            if (!empty($role)) {
                if (is_numeric($role)) {
                    $query->whereHas('documentRoles', function ($rq) use ($role) {
                        $rq->where('aims_roles.id', (int) $role);
                    });
                } elseif (in_array($role, ['super_admin', 'viewer', 'user'])) {
                    $query->where('role', $role);
                } else {
                    $query->whereHas('documentRoles', function ($rq) use ($role) {
                        $rq->where('aims_roles.slug', $role)
                           ->orWhere('aims_roles.name', 'like', "%{$role}%");
                    });
                }
            }

            if ($limit === 'all' || (int) $limit === -1) {
                $users = $query->orderBy('name', 'asc')->get();
                $data = $users->map(fn($u) => [
                    'id'             => $u->id,
                    'name'           => $u->name,
                    'email'          => $u->email,
                    'role'           => $u->role,
                    'department_id'  => $u->department_id,
                    'is_active'      => (bool) $u->is_active,
                    'created_at'     => $u->created_at,
                    'employee'       => $u->employee ? [
                        'id'               => $u->employee->id,
                        'number'           => $u->employee->number,
                        'id_number'        => $u->employee->id_number,
                        'position'         => $u->employee->position,
                        'peran'            => $u->employee->peran,
                        'grade'            => $u->employee->grade,
                        'gender'           => $u->employee->gender,
                        'employee_status'  => $u->employee->employee_status,
                        'marital_status'   => $u->employee->marital_status,
                        'date_of_birth'    => $u->employee->date_of_birth,
                        'blood_type'       => $u->employee->blood_type,
                        'address'          => $u->employee->address,
                        'company_id'       => $u->employee->company_id,
                        'department_id'    => $u->employee->department_id,
                        'company'          => $u->employee->company ? ['id' => $u->employee->company->id, 'company_name' => $u->employee->company->company_name] : null,
                        'department'       => $u->employee->department ? ['id' => $u->employee->department->id, 'name' => $u->employee->department->name] : null,
                    ] : null,
                    'document_roles' => $u->documentRoles->map(fn($dr) => [
                        'id'   => $dr->id,
                        'name' => $dr->name,
                    ]),
                ]);

                return ResponseFormatter::success($data, 'Users retrieved successfully');
            }

            $usersPaginator = $query->latest()->paginate($limit);

            $usersPaginator->through(fn($u) => [
                'id'             => $u->id,
                'name'           => $u->name,
                'email'          => $u->email,
                'role'           => $u->role,
                'department_id'  => $u->department_id,
                'is_active'      => (bool) $u->is_active,
                'created_at'     => $u->created_at,
                'employee'       => $u->employee ? [
                    'id'               => $u->employee->id,
                    'number'           => $u->employee->number,
                    'id_number'        => $u->employee->id_number,
                    'position'         => $u->employee->position,
                    'peran'            => $u->employee->peran,
                    'grade'            => $u->employee->grade,
                    'gender'           => $u->employee->gender,
                    'employee_status'  => $u->employee->employee_status,
                    'marital_status'   => $u->employee->marital_status,
                    'date_of_birth'    => $u->employee->date_of_birth,
                    'blood_type'       => $u->employee->blood_type,
                    'address'          => $u->employee->address,
                    'company_id'       => $u->employee->company_id,
                    'department_id'    => $u->employee->department_id,
                    'company'          => $u->employee->company ? ['id' => $u->employee->company->id, 'company_name' => $u->employee->company->company_name] : null,
                    'department'       => $u->employee->department ? ['id' => $u->employee->department->id, 'name' => $u->employee->department->name] : null,
                ] : null,
                'document_roles' => $u->documentRoles->map(fn($r) => ['id' => $r->id, 'name' => $r->name, 'module_id' => $r->module_id])->values(),
            ]);

            return ResponseFormatter::success($usersPaginator, 'Data user berhasil diambil.');
        } catch (\Exception $e) {
            return ResponseFormatter::error('Gagal: ' . $e->getMessage(), 500);
        }
    }

    /**
     * API: Get master data for dropdowns.
     */
    public function masterData()
    {
        try {
            return ResponseFormatter::success([
                'companies'   => Company::orderBy('company_name')->get(['id', 'company_name']),
                'departments' => Department::orderBy('name')->get(['id', 'name', 'head_id']),
                'roles'       => DB::table('aims_roles')->get(),
                'modules'     => DB::table('aims_modules')->get(),
            ], 'Master data berhasil diambil.');
        } catch (\Exception $e) {
            \Log::error('Master Data Error: ' . $e->getMessage());
            return ResponseFormatter::error('Gagal: ' . $e->getMessage(), 500);
        }
    }

    /**
     * API: Create user + employee.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'email'         => 'required|email|unique:users,email',
            'password'      => ['required', Password::defaults()],
            'is_active'     => 'nullable|boolean',
            'role'          => 'nullable|string|in:super_admin,user,viewer',
            'role_ids'      => 'nullable|array',
            'role_ids.*'    => 'integer|exists:aims_roles,id',
            // Employee fields (optional)
            'with_employee'    => 'boolean',
            'company_id'       => 'nullable|exists:companies,id',
            'department_id'    => 'nullable|exists:departments,id',
            'emp_number'       => 'nullable|string|max:50',
            'emp_id_number'    => 'nullable|string|max:50',
            'emp_position'     => 'nullable|string|max:150',
            'emp_peran'        => 'nullable|string|in:Pengawas,Non Pengawas,Manajemen',
            'emp_grade'        => 'nullable|string|max:100',
            'emp_gender'       => 'nullable|string|max:50',
            'emp_status'       => 'nullable|string|max:100',
            'emp_marital'      => 'nullable|string|max:100',
            'emp_dob'          => 'nullable|date',
            'emp_blood_type'   => 'nullable|string|max:5',
        ]);

        try {
            $user = DB::transaction(function () use ($validated, $request) {
                $user = User::create([
                    'name'     => $validated['name'],
                    'email'    => $validated['email'],
                    'password' => Hash::make($validated['password']),
                    'role'     => $validated['role'] ?? 'viewer',
                    'department_id' => !empty($validated['department_id']) ? $validated['department_id'] : null,
                    'is_active' => $request->has('is_active') ? filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN) : true,
                ]);

                if (!empty($validated['with_employee'])) {
                    Employee::create([
                        'user_id'         => $user->id,
                        'name'            => $validated['name'],
                        'company_id'      => !empty($validated['company_id']) ? $validated['company_id'] : null,
                        'department_id'   => !empty($validated['department_id']) ? $validated['department_id'] : null,
                        'number'          => $validated['emp_number'] ?? null,
                        'id_number'       => $validated['emp_id_number'] ?? null,
                        'position'        => $validated['emp_position'] ?? null,
                        'peran'           => $validated['emp_peran'] ?? null,
                        'grade'           => $validated['emp_grade'] ?? null,
                        'gender'          => $validated['emp_gender'] ?? null,
                        'employee_status' => $validated['emp_status'] ?? null,
                        'marital_status'  => $validated['emp_marital'] ?? null,
                        'date_of_birth'   => !empty($validated['emp_dob']) ? $validated['emp_dob'] : null,
                        'blood_type'      => $validated['emp_blood_type'] ?? null,
                    ]);
                }

                if (!empty($validated['role_ids'])) {
                    $user->documentRoles()->sync($validated['role_ids']);
                    \Cache::flush();
                }

                return $user;
            });

            AdminActivityLogService::log(
                action: 'create',
                resource: 'User',
                resourceId: $user->id,
                description: "Membuat user baru '{$user->name}' ({$user->email})",
                newData: ['id' => $user->id, 'name' => $user->name, 'email' => $user->email],
                request: $request,
            );

            return ResponseFormatter::success(['id' => $user->id], 'User berhasil dibuat.');
        } catch (\Exception $e) {
            \Log::error('User Store Error: ' . $e->getMessage());
            return ResponseFormatter::error('Gagal membuat user: ' . $e->getMessage(), 500);
        }
    }

    /**
     * API: Update user + employee.
     */
    public function update(Request $request, $id)
    {
        $user = User::find($id);
        if (!$user) return ResponseFormatter::error('User tidak ditemukan.', 404);

        $oldData = ['id' => $user->id, 'name' => $user->name, 'email' => $user->email];

        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'email'         => 'required|email|unique:users,email,' . $id,
            'password'      => ['nullable', Password::defaults()],
            'is_active'     => 'nullable|boolean',
            'role'          => 'nullable|string|in:super_admin,user,viewer',
            'role_ids'      => 'nullable|array',
            'role_ids.*'    => 'integer|exists:aims_roles,id',
            'with_employee'    => 'boolean',
            'company_id'       => 'nullable|exists:companies,id',
            'department_id'    => 'nullable|exists:departments,id',
            'emp_number'       => 'nullable|string|max:50',
            'emp_id_number'    => 'nullable|string|max:50',
            'emp_position'     => 'nullable|string|max:150',
            'emp_peran'        => 'nullable|string|in:Pengawas,Non Pengawas,Manajemen',
            'emp_grade'        => 'nullable|string|max:100',
            'emp_gender'       => 'nullable|string|max:50',
            'emp_status'       => 'nullable|string|max:100',
            'emp_marital'      => 'nullable|string|max:100',
            'emp_dob'          => 'nullable|date',
            'emp_blood_type'   => 'nullable|string|max:5',
        ]);

        try {
            DB::transaction(function () use ($validated, $user, $request) {
                $userData = [
                    'name'          => $validated['name'],
                    'email'         => $validated['email'],
                    'department_id' => !empty($validated['department_id']) ? $validated['department_id'] : null,
                ];
                if ($request->has('is_active') || array_key_exists('is_active', $validated)) {
                    $userData['is_active'] = filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN);
                }
                if ($request->has('role')) {
                    $userData['role'] = $validated['role'];
                }
                if (!empty($validated['password'])) {
                    $userData['password'] = Hash::make($validated['password']);
                }
                $user->update($userData);

                if (!empty($validated['with_employee'])) {
                    Employee::updateOrCreate(
                        ['user_id' => $user->id],
                        [
                            'name'            => $validated['name'],
                            'company_id'      => !empty($validated['company_id']) ? $validated['company_id'] : null,
                            'department_id'   => !empty($validated['department_id']) ? $validated['department_id'] : null,
                            'number'          => $validated['emp_number'] ?? null,
                            'id_number'       => $validated['emp_id_number'] ?? null,
                            'position'        => $validated['emp_position'] ?? null,
                            'peran'           => $validated['emp_peran'] ?? null,
                            'grade'           => $validated['emp_grade'] ?? null,
                            'gender'          => $validated['emp_gender'] ?? null,
                            'employee_status' => $validated['emp_status'] ?? null,
                            'marital_status'  => $validated['emp_marital'] ?? null,
                            'date_of_birth'   => !empty($validated['emp_dob']) ? $validated['emp_dob'] : null,
                            'blood_type'      => $validated['emp_blood_type'] ?? null,
                        ]
                    );
                } else {
                    // Kalau toggle "with_employee" dimatiin pas edit, hapus data employee lama
                    $user->employee?->delete();
                }

                $user->documentRoles()->sync($validated['role_ids'] ?? []);
                \Cache::flush();
            });

            $user->refresh();
            AdminActivityLogService::log(
                action: 'update',
                resource: 'User',
                resourceId: $user->id,
                description: "Memperbarui user '{$user->name}' ({$user->email})",
                oldData: $oldData,
                newData: ['id' => $user->id, 'name' => $user->name, 'email' => $user->email],
                request: $request,
            );

            return ResponseFormatter::success(['id' => $user->id], 'User berhasil diperbarui.');
        } catch (\Exception $e) {
            \Log::error('User Update Error: ' . $e->getMessage());
            return ResponseFormatter::error('Gagal: ' . $e->getMessage(), 500);
        }
    }

    /**
     * API: Delete user + employee.
     */
    public function destroy(Request $request, $id)
    {
        $user = User::find($id);
        if (!$user) return ResponseFormatter::error('User tidak ditemukan.', 404);

        $oldData = ['id' => $user->id, 'name' => $user->name, 'email' => $user->email];

        try {
            DB::transaction(function () use ($user) {
                $user->employee?->delete();
                $user->delete();
            });

            AdminActivityLogService::log(
                action: 'delete',
                resource: 'User',
                resourceId: (string) $id,
                description: "Menghapus user '{$oldData['name']}' ({$oldData['email']})",
                oldData: $oldData,
                request: $request,
            );

            return ResponseFormatter::success(null, 'User berhasil dihapus.');
        } catch (\Exception $e) {
            \Log::error('User Destroy Error: ' . $e->getMessage());
            return ResponseFormatter::error('Gagal menghapus: ' . $e->getMessage(), 500);
        }
    }

    /**
     * API: Import user + employee from Excel template.
     */
    public function import(Request $request, \App\Services\UserEmployeeImportService $importService)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls|max:51200',
        ]);

        try {
            $user = $request->user() ?? auth('admin')->user() ?? auth('web')->user();
            $result = $importService->import($request->file('file'), $user);

            return ResponseFormatter::success($result, 'Data User & Employee berhasil diimport.');
        } catch (\Exception $e) {
            \Log::error('User Import Error: ' . $e->getMessage());
            return ResponseFormatter::error('Gagal mengimport data: ' . $e->getMessage(), 500);
        }
    }
}
