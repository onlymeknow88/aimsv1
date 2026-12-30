<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use Carbon\Carbon;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class EmpDbSyncService
{
    const DEFAULT_API_URL = 'https://empdb.example.com/api/PublicApi/EmpNewUpdate';

    /**
     * Whitelist 7 CCOWs (Internal) & 1 Contractor (PPI).
     */
    const ALLOWED_ENTITIES = [
        'PPI' => [
            'type' => 'Contractor',
            'code' => 'PPI',
            'name' => 'Primac Perkasa Indonesia',
        ],
        'AMI' => [
            'type' => 'CCOW',
            'code' => 'AMI',
            'name' => 'DemoMining Minerals Indonesia (AMI)',
        ],
        'MAC' => [
            'type' => 'CCOW',
            'code' => 'MAC',
            'name' => 'PT DemoSite Coal',
        ],
        'LAC' => [
            'type' => 'CCOW',
            'code' => 'LAC',
            'name' => 'PT Lahai Coal',
        ],
        'JAC' => [
            'type' => 'CCOW',
            'code' => 'JAC',
            'name' => 'PT Juloi Coal',
        ],
        'KC' => [
            'type' => 'CCOW',
            'code' => 'KC',
            'name' => 'PT Kalteng Coal',
        ],
        'SBC' => [
            'type' => 'CCOW',
            'code' => 'SBC',
            'name' => 'PT Sumber Barito Coal',
        ],
        'RC' => [
            'type' => 'CCOW',
            'code' => 'RC',
            'name' => 'PT Ratah Coal',
        ],
    ];

    /**
     * Get EMPDB configuration from app_settings.
     */
    public function getConfig(): array
    {
        return [
            'api_url'    => self::DEFAULT_API_URL,
            'sender'     => DB::table('app_settings')->where('id', 'sync_empdb_sender')->value('val') ?? 'HRC',
            'public_key' => DB::table('app_settings')->where('id', 'sync_empdb_public_key')->value('val') ?? '',
            'last_sync'  => DB::table('app_settings')->where('id', 'sync_empdb_last_sync')->value('val') ?? '2024-09-30T00:00:00',
        ];
    }

    /**
     * Save/update EMPDB configuration in app_settings.
     */
    public function updateConfig(array $data): void
    {
        if (isset($data['sender'])) {
            DB::table('app_settings')->updateOrInsert(
                ['id' => 'sync_empdb_sender'],
                ['name' => 'Sync Employe DB Sender', 'val' => trim($data['sender']), 'updated_at' => now()]
            );
        }

        if (isset($data['public_key'])) {
            DB::table('app_settings')->updateOrInsert(
                ['id' => 'sync_empdb_public_key'],
                ['name' => 'Sync Employe DB Key', 'val' => trim($data['public_key']), 'updated_at' => now()]
            );
        }

        if (isset($data['last_sync'])) {
            DB::table('app_settings')->updateOrInsert(
                ['id' => 'sync_empdb_last_sync'],
                ['name' => 'Sync Employee DB Last Sync', 'val' => trim($data['last_sync']), 'updated_at' => now()]
            );
        }
    }

    /**
     * Fetch raw employee data from EMPDB endpoint.
     */
    public function fetchFromEmpDb(?string $lastSync = null, ?string $sender = null, ?string $publicKey = null): array
    {
        $config = $this->getConfig();
        $finalSender    = $sender ?: $config['sender'];
        $finalPublicKey = $publicKey ?: $config['public_key'];
        $finalLastSync  = $lastSync ?: $config['last_sync'];

        $payload = [
            'LastSync'  => $finalLastSync,
            'Sender'    => $finalSender,
            'PublicKey' => $finalPublicKey,
        ];

        $client = new Client([
            'verify'  => false,
            'timeout' => 60,
        ]);

        $response = $client->post($config['api_url'], [
            'headers' => [
                'Content-Type' => 'application/json',
                'Accept'       => 'application/json',
            ],
            'json' => $payload,
        ]);

        $body = (string) $response->getBody();
        $data = json_decode($body, true);

        if (!is_array($data)) {
            throw new \RuntimeException('Respon EMPDB tidak valid atau bukan format JSON array.');
        }

        // Tangani struktur respon dengan wrapper listEmployee (jika null atau tidak ada, kembalikan array kosong)
        if (array_key_exists('listEmployee', $data)) {
            return is_array($data['listEmployee']) ? $data['listEmployee'] : [];
        }

        return is_array($data) ? $data : [];
    }

    /**
     * Determine if an employee row belongs to the allowed 7 CCOWs or PPI Contractor.
     */
    public function matchAllowedEntity(array|object $row): ?array
    {
        $contractor = strtoupper(trim(is_array($row) ? ($row['contractor'] ?? '') : ($row->contractor ?? '')));
        $empNo      = strtoupper(trim(is_array($row) ? ($row['empNo'] ?? ($row['emp_no'] ?? '')) : ($row->emp_no ?? '')));
        $compCode   = strtoupper(trim(is_array($row) ? ($row['companyId'] ?? ($row['company_id'] ?? '')) : ($row->company_id ?? '')));
        $compName   = strtoupper(trim(is_array($row) ? ($row['company'] ?? '') : ($row->company ?? '')));

        // 1. Primac Perkasa Indonesia (Contractor)
        if (
            str_contains($contractor, 'PRIMAC') ||
            str_contains($contractor, 'PPI') ||
            str_starts_with($empNo, 'PPI-') ||
            str_contains($compName, 'PRIMAC') ||
            $compCode === 'PPI'
        ) {
            return self::ALLOWED_ENTITIES['PPI'];
        }

        // 2. Jika memiliki contractor selain PPI (misal MII) -> EXCLUDE
        if (!empty($contractor) && !in_array($contractor, ['-', 'NULL'])) {
            return null;
        }

        // 3. Normalisasi CCOW code
        if ($compCode === 'MC' || str_contains($compName, 'DEMOSITE')) {
            $compCode = 'MAC';
        } elseif ($compCode === 'LC' || str_contains($compName, 'LAHAI')) {
            $compCode = 'LAC';
        } elseif ($compCode === 'JC' || str_contains($compName, 'JULOI')) {
            $compCode = 'JAC';
        }

        if (isset(self::ALLOWED_ENTITIES[$compCode])) {
            return self::ALLOWED_ENTITIES[$compCode];
        }

        return null;
    }

    /**
     * Resolve company ID in companies table, prioritizing PPI for Primac Perkasa Indonesia.
     */
    public function resolveCompanyId(array|object $row, $companiesByCode, $companiesByName): ?string
    {
        $entity = $this->matchAllowedEntity($row);
        if (!$entity) {
            return null;
        }

        $code = $entity['code'];
        $comp = $companiesByCode->get($code) ?? $companiesByName->get(strtoupper($entity['name']));
        return $comp?->id;
    }

    /**
     * Execute sync operation directly from EMPDB API into users & employees.
     * 
     * Mekanisme Pencocokan:
     * - Tabel users: Dicocokkan berdasarkan email.
     * - Tabel employees: Dicocokkan berdasarkan number (NRP/NIK) -> user_id -> name (case-insensitive).
     * 
     * Aturan Kolom:
     * - users: email, name, username (user_name), department_id, is_active (!is_disable), role = 'user', updated_at = now()
     * - employees: name, number (emp_no), position (job_title), grade (job_level/emp_level), gender,
     *              company_id (resolved), department_id (resolved/auto-created in departments),
     *              employee_status (!is_disable ? 'Active' : 'Inactive'),
     *              resign_date, updated_at = now()
     * - departments: auto-upsert berdasarkan code/document_code & departmentName dari EMPDB.
     * - Whitelist: Hanya 7 CCOW (AMI, MAC, LAC, JAC, KC, SBC, RC) & PPI Contractor.
     */
    public function sync(?string $lastSync = null, ?string $sender = null, ?string $publicKey = null, ?User $adminUser = null, ?string $ccowFilter = null): array
    {
        // Cegah timeout pada pemrosesan batch besar
        if (!ini_get('safe_mode')) {
            @set_time_limit(300);
            @ini_set('max_execution_time', '300');
            @ini_set('memory_limit', '512M');
        }

        $startTime = microtime(true);
        $records = $this->fetchFromEmpDb($lastSync, $sender, $publicKey);

        $nowSyncTimestamp = now()->format('Y-m-d\TH:i:s');

        if (empty($records)) {
            return [
                'success'               => true,
                'total_fetched'         => 0,
                'total_processed'       => 0,
                'users_created'         => 0,
                'users_updated'         => 0,
                'employees_created'     => 0,
                'employees_updated'     => 0,
                'departments_created'   => 0,
                'departments_linked'    => 0,
                'failed'                => 0,
                'excluded'              => 0,
                'errors'                => [],
                'duration_sec'          => round(microtime(true) - $startTime, 2),
                'last_sync'             => $nowSyncTimestamp,
                'message'               => 'Tidak ada data pembaruan karyawan baru dari EMPDB (No Updated data).',
            ];
        }

        $companies = Company::all();
        $companiesByCode = $companies->keyBy(fn($c) => strtoupper(trim($c->document_code ?? '')));
        $companiesByName = $companies->keyBy(fn($c) => strtoupper(trim($c->company_name ?? '')));

        // ── Optimasi: Preload data department, user dan employee ke memori untuk mencegah N+1 Query ──
        $existingDepartmentsByName = Department::withTrashed()
            ->get()
            ->keyBy(fn($d) => strtolower(trim($d->name ?? '')));

        $allEmails = [];
        $allEmpNos = [];
        $allNames  = [];
        foreach ($records as $r) {
            if (is_array($r) || is_object($r)) {
                $e = is_array($r) ? ($r['email'] ?? null) : ($r->email ?? null);
                $n = is_array($r) ? ($r['empNo'] ?? null) : ($r->empNo ?? null);
                $m = is_array($r) ? ($r['name'] ?? null)  : ($r->name ?? null);
                if (!empty($e)) $allEmails[] = strtolower(trim($e));
                if (!empty($n)) $allEmpNos[] = strtoupper(trim($n));
                if (!empty($m)) $allNames[]  = strtolower(trim($m));
            }
        }
        $allEmails = array_values(array_unique($allEmails));
        $allEmpNos = array_values(array_unique($allEmpNos));
        $allNames  = array_values(array_unique($allNames));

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

        $totalFetched            = count($records);
        $totalProcessed          = 0;
        $totalUsersCreated       = 0;
        $totalUsersUpdated       = 0;
        $totalEmployeesCreated   = 0;
        $totalEmployeesUpdated   = 0;
        $totalDepartmentsCreated = 0;
        $totalDepartmentsLinked  = 0;
        $syncedUserIds           = [];
        $failed                  = 0;
        $excluded                = 0;
        $errors                  = [];

        // Pre-compute satu dummy hash password untuk menghemat ratusan detik komputasi Bcrypt pada 584 iterasi
        $defaultPasswordHash = Hash::make(Str::random(32));

        DB::beginTransaction();
        try {
            foreach ($records as $index => $row) {
                if (!is_array($row) && !is_object($row)) {
                    continue;
                }

                $matchedEntity = $this->matchAllowedEntity($row);
                if (!$matchedEntity) {
                    $excluded++;
                    continue;
                }

                if ($ccowFilter && strtoupper($ccowFilter) !== 'ALL' && strtoupper($ccowFilter) !== $matchedEntity['code']) {
                    continue;
                }

                $totalProcessed++;

                try {
                    $email    = isset($row['email']) ? strtolower(trim($row['email'])) : null;
                    $empNo    = isset($row['empNo']) ? trim($row['empNo']) : null;
                    $name     = isset($row['name']) ? trim($row['name']) : ($email ?: 'Employee ' . ($index + 1));
                    $userName = isset($row['userName']) ? trim($row['userName']) : ($email ?: null);
                    $normName = strtolower(trim($name));

                    if (!$email && !$empNo && !$name) {
                        $failed++;
                        continue;
                    }

                    $companyId = $this->resolveCompanyId($row, $companiesByCode, $companiesByName);

                    // ── 0. Sinkronisasi Department: Auto-upsert ke tabel departments ─────────
                    $dCode = strtoupper(trim(is_array($row) ? ($row['department'] ?? '') : ($row->department ?? '')));
                    $dName = trim(is_array($row) ? ($row['departmentName'] ?? '') : ($row->departmentName ?? ''));

                    $departmentId = null;
                    if (!empty($dCode) && !in_array($dCode, ['-', 'NULL']) && !empty($dName) && !in_array($dName, ['-', 'NULL'])) {
                        $normDName = strtolower(trim($dName));

                        $dept = $existingDepartmentsByName->get($normDName);

                        if (!$dept) {
                            $formattedName = ucwords(strtolower($dName));
                            $dept = Department::create([
                                'id'         => (string) Str::uuid(),
                                'name'       => $formattedName,
                                'head_id'    => null,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                            $existingDepartmentsByName->put($normDName, $dept);
                            $totalDepartmentsCreated++;
                        } elseif ($dept->trashed()) {
                            $dept->restore();
                        }

                        $departmentId = $dept->id;
                        $totalDepartmentsLinked++;
                    }

                    // ── 1. Cari existing user & employee terlebih dahulu ─────────
                    $user = null;
                    if (!empty($normName) && $existingUsersByName->has($normName)) {
                        $user = $existingUsersByName->get($normName);
                    } elseif ($email && $existingUsersByEmail->has($email)) {
                        $user = $existingUsersByEmail->get($email);
                    }

                    $employee = null;
                    if (!empty($normName) && $existingEmployeesByName->has($normName)) {
                        $employee = $existingEmployeesByName->get($normName);
                    } elseif ($empNo && $existingEmployeesByNumber->has(strtoupper($empNo))) {
                        $employee = $existingEmployeesByNumber->get(strtoupper($empNo));
                    } elseif ($user && $existingEmployeesByUserId->has($user->id)) {
                        $employee = $existingEmployeesByUserId->get($user->id);
                    }

                    // ── 2. Resolusi status aktif dari tanggal resign (resign_date) ─────────
                    // Karyawan yang memiliki tanggal resign dan sudah lewat/hari ini berstatus NONAKTIF.
                    // Karyawan tanpa tanggal resign (NULL/kosong/tidak dikirim EMPDB) tetap AKTIF selama tidak di-disable.
                    $rawResign = is_array($row) ? ($row['resignDate'] ?? null) : ($row->resignDate ?? null);
                    $trimmedResign = $rawResign !== null ? substr(trim((string) $rawResign), 0, 10) : '';
                    $effectiveResignDate = in_array(strtolower($trimmedResign), ['', 'null', '0000-00-00', '0001-01-01', '1900-01-01'], true)
                        ? null
                        : $trimmedResign;

                    $hasResigned = false;
                    if (!empty($effectiveResignDate)) {
                        try {
                            $hasResigned = Carbon::parse($effectiveResignDate)->lte(Carbon::today());
                        } catch (\Throwable $e) {
                            $hasResigned = true;
                        }
                    }

                    $isDisable = filter_var($row['isDisable'] ?? false, FILTER_VALIDATE_BOOLEAN);
                    $isActive       = !$hasResigned && !$isDisable;
                    $employeeStatus = $isActive ? 'Active' : 'Inactive';

                    // ── 3. Tabel users ─────────
                    if (!$user && $email) {
                        $userPayload = [
                            'id'         => (string) Str::uuid(),
                            'name'       => $name,
                            'email'      => $email,
                            'username'   => $userName,
                            'password'   => $defaultPasswordHash,
                            'role'       => 'user',
                            'is_active'  => $isActive,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                        if ($departmentId) {
                            $userPayload['department_id'] = $departmentId;
                        }
                        $user = User::create($userPayload);
                        $existingUsersByEmail->put($email, $user);
                        $existingUsersByName->put($normName, $user);
                        $totalUsersCreated++;
                    } elseif ($user) {
                        if ($user->trashed()) {
                            $user->restore();
                        }
                        $userUpdatePayload = [
                            'name'       => $name,
                            'username'   => $userName ?: $user->username,
                            'is_active'  => $isActive,
                            'updated_at' => now(),
                        ];
                        if ($departmentId) {
                            $userUpdatePayload['department_id'] = $departmentId;
                        }
                        // Jika email di EMPDB berbeda dan tidak bentrok dengan user lain, update email ke yang resmi
                        if ($email && $user->email !== $email) {
                            $emailConflict = User::where('email', $email)->where('id', '!=', $user->id)->exists();
                            if (!$emailConflict) {
                                $userUpdatePayload['email'] = $email;
                            }
                        }

                        // Safeguard Production: Password user eksisting tidak boleh ditimpa saat sinkronisasi
                        unset($userUpdatePayload['password']);

                        $user->update($userUpdatePayload);
                        $existingUsersByEmail->put(strtolower(trim($user->email)), $user);
                        $existingUsersByName->put($normName, $user);
                        $totalUsersUpdated++;
                    }

                    if ($user) {
                        $syncedUserIds[] = $user->id;
                    }

                    // ── 4. Resolusi Data Roster & Jadwal Site dari EMPDB ─────────
                    $rawRoster = isset($row['roster']) ? trim((string)$row['roster']) : null;
                    $normalizedRoster = null;
                    if (!empty($rawRoster)) {
                        // Normalisasi format '05:02' -> '5:2', '08:02' -> '8:2'
                        if (preg_match('/^0?([1-9]\d*):0?([1-9]\d*)$/', $rawRoster, $m)) {
                            $normalizedRoster = "{$m[1]}:{$m[2]}";
                        } else {
                            $normalizedRoster = $rawRoster;
                        }
                    }

                    $effectiveDateOnsite = !empty($row['effectiveDateOnsite'])
                        ? substr(trim((string)$row['effectiveDateOnsite']), 0, 10)
                        : null;
                    $workSchedule = !empty($row['workSchedule']) ? trim((string)$row['workSchedule']) : null;

                    // ── 5. Tabel employees ─────────
                    $employeePayload = [
                        'name'                  => $name,
                        'position'              => $row['jobTitle'] ?? $employee?->position,
                        'grade'                 => $row['jobLevel'] ?? ($row['empLevel'] ?? $employee?->grade),
                        'gender'                => $row['gender'] ?? $employee?->gender,
                        'employee_status'       => $employeeStatus,
                        'resign_date'           => $effectiveResignDate,
                        'roster'                => $normalizedRoster ?? $employee?->roster,
                        'effective_date_onsite' => $effectiveDateOnsite ?? $employee?->effective_date_onsite,
                        'work_schedule'         => $workSchedule ?? $employee?->work_schedule,
                        'updated_at'            => now(),
                    ];

                    if ($companyId) {
                        $employeePayload['company_id'] = $companyId;
                    }
                    if ($empNo) {
                        $employeePayload['number'] = $empNo;
                    }
                    if ($user) {
                        $employeePayload['user_id'] = $user->id;
                    }
                    if ($departmentId) {
                        $employeePayload['department_id'] = $departmentId;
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
                        $existingEmployeesByName->put(strtolower(trim($name)), $newEmp);
                        $totalEmployeesCreated++;
                    }
                } catch (\Exception $recordEx) {
                    $failed++;
                    if (count($errors) < 5) {
                        $errors[] = "Baris {$index}: " . $recordEx->getMessage();
                    }
                }
            }

            // ── 3. Sinkronisasi Module Roles: Viewer Document & CoE Viewer ──
            $syncedUserIds = array_values(array_unique($syncedUserIds));
            if (!empty($syncedUserIds)) {
                $docViewerRoleId  = DB::table('aims_roles')->where('module_id', 1)->where('slug', 'viewer_document')->value('id') ?? 40;
                $docControlRoleId = DB::table('aims_roles')->where('slug', 'document_control')->value('id') ?? 5;
                $coerViewerRoleId = DB::table('aims_roles')->where('slug', 'coe_viewer')->value('id') ?? 13;
                $coeAdminRoleId   = DB::table('aims_roles')->where('slug', 'coe_admin')->value('id') ?? 12;

                $existingRoles = DB::table('aims_user_roles')
                    ->whereIn('user_id', $syncedUserIds)
                    ->whereIn('role_id', [$docViewerRoleId, $docControlRoleId, $coerViewerRoleId])
                    ->get()
                    ->groupBy('user_id')
                    ->map(fn($rows) => $rows->pluck('role_id')->toArray());

                $rolesToInsert = [];
                foreach ($syncedUserIds as $uid) {
                    $userAssignedRoles = $existingRoles->get($uid) ?? [];
                    // User yang sudah memiliki role Document Control tidak diberikan role Viewer Document
                    if (!in_array($docViewerRoleId, $userAssignedRoles) && !in_array($docControlRoleId, $userAssignedRoles)) {
                        $rolesToInsert[] = ['user_id' => $uid, 'role_id' => $docViewerRoleId];
                    }
                    if (!in_array($coerViewerRoleId, $userAssignedRoles)) {
                        $rolesToInsert[] = ['user_id' => $uid, 'role_id' => $coerViewerRoleId];
                    }
                }

                if (!empty($rolesToInsert)) {
                    foreach (array_chunk($rolesToInsert, 500) as $chunk) {
                        DB::table('aims_user_roles')->insertOrIgnore($chunk);
                    }
                }

                // Cabut role Viewer Document jika user telah memiliki role Document Control
                $dcUserIds = DB::table('aims_user_roles')
                    ->whereIn('user_id', $syncedUserIds)
                    ->where('role_id', $docControlRoleId)
                    ->pluck('user_id')
                    ->toArray();

                if (!empty($dcUserIds)) {
                    DB::table('aims_user_roles')
                        ->whereIn('user_id', $dcUserIds)
                        ->where('role_id', $docViewerRoleId)
                        ->delete();
                }

                // Untuk module CoE, non-superadmin hanya boleh view saja (copot role admin jika ada)
                $superAdminUserIds = User::whereIn('id', $syncedUserIds)
                    ->where('role', 'super_admin')
                    ->pluck('id')
                    ->toArray();

                $nonSuperAdminUserIds = array_diff($syncedUserIds, $superAdminUserIds);
                if (!empty($nonSuperAdminUserIds) && $coeAdminRoleId) {
                    DB::table('aims_user_roles')
                        ->whereIn('user_id', $nonSuperAdminUserIds)
                        ->where('role_id', $coeAdminRoleId)
                        ->delete();
                }

                \Cache::flush();
            }

            DB::table('app_settings')->updateOrInsert(
                ['id' => 'sync_empdb_last_sync'],
                ['name' => 'Sync Employee DB Last Sync', 'val' => $nowSyncTimestamp, 'updated_at' => now()]
            );

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('EMPDB Direct Sync Transaction Failed: ' . $e->getMessage());
            throw $e;
        }

        $duration = round(microtime(true) - $startTime, 2);

        AdminActivityLogService::log(
            action: 'update',
            resource: 'SyncEmpDbDirect',
            resourceId: null,
            description: "Direct Sync EMPDB ke Users & Employees ({$totalProcessed} diproses: {$totalUsersCreated} user baru, {$totalUsersUpdated} user update, {$totalEmployeesCreated} employee baru, {$totalEmployeesUpdated} employee update, {$totalDepartmentsCreated} department baru, {$totalDepartmentsLinked} terhubung department, {$excluded} excluded) dalam {$duration} detik.",
            newData: [
                'total_fetched'       => $totalFetched,
                'total_processed'     => $totalProcessed,
                'users_created'       => $totalUsersCreated,
                'users_updated'       => $totalUsersUpdated,
                'employees_created'   => $totalEmployeesCreated,
                'employees_updated'   => $totalEmployeesUpdated,
                'departments_created' => $totalDepartmentsCreated,
                'departments_linked'  => $totalDepartmentsLinked,
                'failed'              => $failed,
                'excluded'            => $excluded,
                'last_sync'           => $nowSyncTimestamp,
                'duration_sec'        => $duration,
            ]
        );

        return [
            'success'               => true,
            'total_fetched'         => $totalFetched,
            'total_processed'       => $totalProcessed,
            'users_created'         => $totalUsersCreated,
            'users_updated'         => $totalUsersUpdated,
            'employees_created'     => $totalEmployeesCreated,
            'employees_updated'     => $totalEmployeesUpdated,
            'departments_created'   => $totalDepartmentsCreated,
            'departments_linked'    => $totalDepartmentsLinked,
            'failed'                => $failed,
            'excluded'              => $excluded,
            'errors'                => $errors,
            'duration_sec'          => $duration,
            'last_sync'             => $nowSyncTimestamp,
        ];
    }
}
