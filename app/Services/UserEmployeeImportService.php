<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;

class UserEmployeeImportService
{
    /**
     * Import user and employee data from an uploaded Excel spreadsheet.
     */
    public function import(UploadedFile|string $file, ?User $adminUser = null): array
    {
        $filePath = is_string($file) ? $file : $file->getRealPath();

        // 1. Load spreadsheet
        $spreadsheet = IOFactory::load($filePath);

        // Pilih sheet 'Data_User_Employee' jika ada, fallback ke sheet aktif
        $sheet = $spreadsheet->getSheetByName('Data_User_Employee') ?: $spreadsheet->getActiveSheet();
        $highestRow = $sheet->getHighestRow();

        if ($highestRow < 5) {
            return [
                'success'           => false,
                'message'           => 'Berkas Excel tidak memiliki baris data (data dimulai dari baris 5).',
                'total_rows'        => 0,
                'users_created'     => 0,
                'users_updated'     => 0,
                'employees_created' => 0,
                'employees_updated' => 0,
                'failed'            => 0,
                'errors'            => [],
            ];
        }

        // 2. Preload lookup data in-memory
        $companies = Company::all();
        $companiesByCode = $companies->keyBy(fn($c) => strtoupper(trim($c->document_code ?? '')));
        $companiesByName = $companies->keyBy(fn($c) => strtoupper(trim($c->company_name ?? '')));

        $departments = Department::all();
        $departmentsByName = $departments->keyBy(fn($d) => strtolower(trim($d->name ?? '')));

        // Read all rows into memory first
        $rawRows = [];
        for ($r = 5; $r <= $highestRow; $r++) {
            $name     = trim((string) $sheet->getCell("B{$r}")->getValue());
            $email    = strtolower(trim((string) $sheet->getCell("C{$r}")->getValue()));
            $username = trim((string) $sheet->getCell("D{$r}")->getValue());
            $role     = trim((string) $sheet->getCell("E{$r}")->getValue());
            $status   = trim((string) $sheet->getCell("F{$r}")->getValue());
            $empNo    = trim((string) $sheet->getCell("G{$r}")->getValue());
            $ktp      = trim((string) $sheet->getCell("H{$r}")->getValue());
            $compName = trim((string) $sheet->getCell("I{$r}")->getValue());
            $deptName = trim((string) $sheet->getCell("J{$r}")->getValue());
            $position = trim((string) $sheet->getCell("N{$r}")->getValue());
            $grade    = trim((string) $sheet->getCell("O{$r}")->getValue());
            $gender   = trim((string) $sheet->getCell("P{$r}")->getValue());
            $dob      = trim((string) $sheet->getCell("Q{$r}")->getValue());
            $blood    = trim((string) $sheet->getCell("R{$r}")->getValue());
            $marital  = trim((string) $sheet->getCell("S{$r}")->getValue());
            $address  = trim((string) $sheet->getCell("T{$r}")->getValue());
            $empStat  = trim((string) $sheet->getCell("U{$r}")->getValue());
            $resign   = trim((string) $sheet->getCell("V{$r}")->getValue());
            $peranRaw = trim((string) $sheet->getCell("W{$r}")->getValue());

            // Helper to clean 'null' string
            $cleanNull = fn($val) => (strtolower($val) === 'null' || $val === '') ? null : $val;

            $cleanedName  = $cleanNull($name);
            $cleanedEmail = $cleanNull($email);
            $cleanedEmpNo = $cleanNull($empNo);

            // Normalisasi peran (Pengawas, Non Pengawas, Manajemen)
            $cleanedPeran = null;
            if ($cleanNull($peranRaw)) {
                $pLower = strtolower($peranRaw);
                if (str_contains($pLower, 'non')) {
                    $cleanedPeran = 'Non Pengawas';
                } elseif (str_contains($pLower, 'manajemen') || str_contains($pLower, 'management')) {
                    $cleanedPeran = 'Manajemen';
                } elseif (str_contains($pLower, 'pengawas')) {
                    $cleanedPeran = 'Pengawas';
                }
            }

            // Skip empty rows
            if (!$cleanedName && !$cleanedEmail && !$cleanedEmpNo) {
                continue;
            }

            $rawRows[] = [
                'row_index'       => $r,
                'name'            => $cleanedName ?: ($cleanedEmail ?: 'Employee'),
                'email'           => $cleanedEmail,
                'username'        => $cleanNull($username),
                'role'            => $cleanNull($role) ?: 'user',
                'account_status'  => $cleanNull($status) ?: 'Active',
                'emp_no'          => $cleanedEmpNo,
                'ktp'             => $cleanNull($ktp),
                'company'         => $cleanNull($compName),
                'department'      => $cleanNull($deptName),
                'position'        => $cleanNull($position),
                'peran'           => $cleanedPeran,
                'grade'           => $cleanNull($grade),
                'gender'          => $cleanNull($gender),
                'date_of_birth'   => $cleanNull($dob),
                'blood_type'      => $cleanNull($blood),
                'marital_status'  => $cleanNull($marital),
                'address'         => $cleanNull($address),
                'employee_status' => $cleanNull($empStat) ?: 'Active',
                'resign_date'     => $cleanNull($resign),
            ];
        }

        if (empty($rawRows)) {
            return [
                'success'           => false,
                'message'           => 'Tidak ada data valid yang ditemukan untuk diimport.',
                'total_rows'        => 0,
                'users_created'     => 0,
                'users_updated'     => 0,
                'employees_created' => 0,
                'employees_updated' => 0,
                'failed'            => 0,
                'errors'            => [],
            ];
        }

        // 3. Preload existing users and employees into hash maps
        $allEmails = array_values(array_filter(array_unique(array_column($rawRows, 'email'))));
        $allEmpNos = array_values(array_filter(array_unique(array_column($rawRows, 'emp_no'))));
        $allNames  = array_values(array_filter(array_unique(array_map(fn($r) => strtolower(trim($r['name'])), $rawRows))));

        $existingUsersByEmail = User::withTrashed()
            ->whereIn('email', $allEmails)
            ->get()
            ->keyBy(fn($u) => strtolower(trim($u->email)));

        $existingUsersByName = User::withTrashed()
            ->whereIn(DB::raw('LOWER(TRIM(name))'), $allNames)
            ->get()
            ->keyBy(fn($u) => strtolower(trim($u->name)));

        $existingEmployeesByNumber = Employee::whereIn('number', $allEmpNos)
            ->get()
            ->keyBy(fn($e) => strtoupper(trim($e->number)));

        $existingEmployeesByUserId = Employee::whereIn('user_id', $existingUsersByEmail->pluck('id')->merge($existingUsersByName->pluck('id'))->unique())
            ->get()
            ->keyBy('user_id');

        $existingEmployeesByName = Employee::all()
            ->keyBy(fn($e) => strtolower(trim($e->name)));

        // Precompute default password hash once
        $defaultPasswordHash = Hash::make(Str::random(32));

        $totalUsersCreated     = 0;
        $totalUsersUpdated     = 0;
        $totalEmployeesCreated = 0;
        $totalEmployeesUpdated = 0;
        $failed                = 0;
        $errors                = [];

        DB::beginTransaction();
        try {
            foreach ($rawRows as $item) {
                try {
                    $name     = $item['name'];
                    $email    = $item['email'];
                    $normName = strtolower(trim($name));

                    $hasResigned = false;
                    if (!empty($item['resign_date'])) {
                        try {
                            $hasResigned = Carbon::parse(substr(trim($item['resign_date']), 0, 10))->lte(Carbon::today());
                        } catch (\Throwable $e) {
                            $hasResigned = true;
                        }
                    }

                    $isActive = strtolower($item['account_status']) !== 'inactive' && !$hasResigned;

                    // ── A. Upsert User ──
                    $user = null;
                    if (!empty($normName) && $existingUsersByName->has($normName)) {
                        $user = $existingUsersByName->get($normName);
                    } elseif ($email && $existingUsersByEmail->has($email)) {
                        $user = $existingUsersByEmail->get($email);
                    }

                    if (!$user && $email) {
                        $user = User::create([
                            'id'         => (string) Str::uuid(),
                            'name'       => $name,
                            'email'      => $email,
                            'username'   => $item['username'] ?: $email,
                            'password'   => $defaultPasswordHash,
                            'role'       => $item['role'] ?: 'user',
                            'is_active'  => $isActive,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                        $existingUsersByEmail->put($email, $user);
                        $existingUsersByName->put($normName, $user);
                        $totalUsersCreated++;
                    } elseif ($user) {
                        if ($user->trashed()) {
                            $user->restore();
                        }
                        $userUpdateData = [
                            'name'       => $name,
                            'username'   => $item['username'] ?: $user->username,
                            'is_active'  => $isActive,
                            'updated_at' => now(),
                        ];
                        if ($email && $user->email !== $email) {
                            $conflict = User::where('email', $email)->where('id', '!=', $user->id)->exists();
                            if (!$conflict) {
                                $userUpdateData['email'] = $email;
                            }
                        }

                        // Safeguard Production: Password user eksisting tidak boleh ditimpa saat import Excel
                        unset($userUpdateData['password']);

                        $user->update($userUpdateData);
                        $existingUsersByEmail->put(strtolower(trim($user->email)), $user);
                        $existingUsersByName->put($normName, $user);
                        $totalUsersUpdated++;
                    }

                    // ── B. Resolusi Company & Department ──
                    $companyId = null;
                    if ($item['company']) {
                        $compKey = strtoupper(trim($item['company']));
                        $comp = $companiesByName->get($compKey) ?? $companiesByCode->get($compKey);
                        $companyId = $comp?->id;
                    }

                    $departmentId = null;
                    if ($item['department']) {
                        $deptKey = strtolower(trim($item['department']));
                        $dept = $departmentsByName->get($deptKey);
                        $departmentId = $dept?->id;
                    }

                    // ── C. Upsert Employee ──
                    $employee = null;
                    $empNo = $item['emp_no'];

                    if (!empty($normName) && $existingEmployeesByName->has($normName)) {
                        $employee = $existingEmployeesByName->get($normName);
                    } elseif ($empNo && $existingEmployeesByNumber->has(strtoupper($empNo))) {
                        $employee = $existingEmployeesByNumber->get(strtoupper($empNo));
                    } elseif ($user && $existingEmployeesByUserId->has($user->id)) {
                        $employee = $existingEmployeesByUserId->get($user->id);
                    }

                    $employeePayload = [
                        'name'            => $name,
                        'position'        => $item['position'] ?: $employee?->position,
                        'peran'           => $item['peran'] ?: $employee?->peran,
                        'grade'           => $item['grade'] ?: $employee?->grade,
                        'gender'          => $item['gender'] ?: $employee?->gender,
                        'employee_status' => $item['employee_status'] ?: ($employee?->employee_status ?: 'Active'),
                        'updated_at'      => now(),
                    ];

                    if ($companyId) {
                        $employeePayload['company_id'] = $companyId;
                    }
                    if ($departmentId) {
                        $employeePayload['department_id'] = $departmentId;
                    }
                    if ($empNo) {
                        $employeePayload['number'] = $empNo;
                    }
                    if ($item['ktp']) {
                        $employeePayload['id_number'] = $item['ktp'];
                    }
                    if ($item['date_of_birth']) {
                        $employeePayload['date_of_birth'] = substr($item['date_of_birth'], 0, 10);
                    }
                    if ($item['blood_type']) {
                        $employeePayload['blood_type'] = $item['blood_type'];
                    }
                    if ($item['marital_status']) {
                        $employeePayload['marital_status'] = $item['marital_status'];
                    }
                    if ($item['address']) {
                        $employeePayload['address'] = $item['address'];
                    }
                    if ($item['resign_date']) {
                        $employeePayload['resign_date'] = substr($item['resign_date'], 0, 10);
                    }
                    if ($user) {
                        $employeePayload['user_id'] = $user->id;
                    }

                    if ($employee) {
                        $employee->update($employeePayload);
                        $totalEmployeesUpdated++;
                    } else {
                        $newEmp = Employee::create(array_merge($employeePayload, [
                            'id'         => (string) Str::uuid(),
                            'created_at' => now(),
                        ]));
                        if ($empNo) {
                            $existingEmployeesByNumber->put(strtoupper($empNo), $newEmp);
                        }
                        if ($user) {
                            $existingEmployeesByUserId->put($user->id, $newEmp);
                        }
                        $existingEmployeesByName->put($normName, $newEmp);
                        $totalEmployeesCreated++;
                    }
                } catch (\Exception $ex) {
                    $failed++;
                    if (count($errors) < 5) {
                        $errors[] = "Baris {$item['row_index']} ({$item['name']}): " . $ex->getMessage();
                    }
                }
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('UserEmployeeImportService Failed: ' . $e->getMessage());
            throw $e;
        }

        AdminActivityLogService::log(
            action: 'create',
            resource: 'UserEmployeeImport',
            resourceId: null,
            description: "Import Excel User & Employee (" . count($rawRows) . " baris: {$totalUsersCreated} user baru, {$totalUsersUpdated} user update, {$totalEmployeesCreated} employee baru, {$totalEmployeesUpdated} employee update, {$failed} gagal).",
            newData: [
                'total_rows'        => count($rawRows),
                'users_created'     => $totalUsersCreated,
                'users_updated'     => $totalUsersUpdated,
                'employees_created' => $totalEmployeesCreated,
                'employees_updated' => $totalEmployeesUpdated,
                'failed'            => $failed,
            ]
        );

        return [
            'success'           => true,
            'total_rows'        => count($rawRows),
            'users_created'     => $totalUsersCreated,
            'users_updated'     => $totalUsersUpdated,
            'employees_created' => $totalEmployeesCreated,
            'employees_updated' => $totalEmployeesUpdated,
            'failed'            => $failed,
            'errors'            => $errors,
        ];
    }
}
