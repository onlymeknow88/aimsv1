<?php

namespace App\Console\Commands;

use App\Models\AreaLocation;
use App\Models\AreaManager;
use App\Models\Department;
use App\Models\Section;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ImportSectionMasterDataCommand extends Command
{
    protected $signature = 'master:import-section {--file=docs/Section.xlsx} {--dry-run}';
    protected $description = 'Import Section, Area Location, dan Area Manager dari file Excel master data';

    public function handle()
    {
        $filePath = base_path($this->option('file'));
        $isDryRun = $this->option('dry-run');

        if (!file_exists($filePath)) {
            $this->error("File tidak ditemukan: {$filePath}");
            return Command::FAILURE;
        }

        $this->info("Membaca file: {$filePath}");

        $deptMap = [
            'Port Ops & Maintenance'         => 'Port Operation & Maintenance',
            'HRGA'                           => 'Ga Site',
            'Logistic'                       => 'Logistic',
            'OHS'                            => 'Health & Safety',
            'Environmental'                  => 'Environment',
            'Govrel-Comrel'                  => 'Government Relations',
            'Project'                        => 'Project Management',
            'Fixed Plant Maintenance'        => 'Fixed Plant Maintenance',
            'Civil Road & Special Operation' => 'Civil, Road & Special Operations',
            'IT'                             => 'Information Technology',
            'Mining Operation'               => 'Mining',
            'Project Construction'           => 'Project Construction',
            'Geology Field Operation -GFO'   => 'Geology Field Operation',
            'Geology Development'            => 'Geology & Development',
            'CPP Operation'                  => 'Chpp Operations',
            'CHPP Operation'                 => 'Chpp Operations',
            'Maintenance'                    => 'Fixed Plant Maintenance',
        ];

        $userAlias = [
            'Herry Noe'           => 'Herry Nugroho',
            'Bustanul. M'         => 'Bustanul Muhadisin',
            'Thedy Sanjaya'       => 'Thedy Senjaya',
            'Teodhorus Haryo'     => 'Teodorus Haryo Priyo S',
            'Abdullah N. Said'    => 'Abdullah',
            'Alan Kinata Putra'   => 'Alan Kinata',
            'Franklin Chandra PS' => 'Franklin Chandra Pragnyono Seto',
            'Al Faqih Nur M.'     => 'Al Faqih Nur Muhammad',
            'Hawinakalelo'        => 'Hawinakalelo K N Megans',
            'Roy Victoria'        => 'Roy Victoria Latuihamallo',
        ];

        $reader = IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(true);
        $sheet = $reader->load($filePath)->getActiveSheet();
        $rows  = $sheet->toArray();

        $currentGroup = null;
        $lastLoc      = null;
        $lastDept     = null;
        $parsedSections = [];

        // Parse baris demi baris
        for ($i = 2; $i < count($rows); $i++) {
            $row  = $rows[$i];
            $col0 = trim((string) ($row[0] ?? ''));
            $col1 = trim((string) ($row[1] ?? ''));
            $col2 = trim((string) ($row[2] ?? ''));
            $col3 = trim((string) ($row[3] ?? ''));
            $col4 = trim((string) ($row[4] ?? ''));

            // Deteksi Group Header (A. AREA PORT TUHUP, B. AREA HAULING, dll.)
            if (preg_match('/^[A-Z]$/', $col0) && !empty($col1) && empty($col2)) {
                $currentGroup = trim(preg_replace('/^AREA\s+/i', '', $col1));
                $currentGroup = trim(preg_replace('/\s+/', ' ', $currentGroup));
                $lastLoc      = null;
                $lastDept     = null;
                continue;
            }

            if (empty($col0) && empty($col1) && empty($col2) && empty($col3) && empty($col4)) {
                continue;
            }

            // PJA continuation (bullet point di kolom 4)
            if (empty($col1) && empty($col2) && !empty($col4)) {
                $cleanPja = trim(preg_replace('/^[·\s\-\*\•\x{00A0}]+/u', '', $col4));
                if ($lastLoc && $lastDept && $currentGroup) {
                    $secKey = $currentGroup . ' - ' . $lastDept;
                    $locIdx = count($parsedSections[$secKey]['locations']) - 1;
                    if ($locIdx >= 0 && !empty($cleanPja)) {
                        $parsedSections[$secKey]['locations'][$locIdx]['pjas'][] = $cleanPja;
                    }
                }
                continue;
            }

            if (!empty($col1) && !empty($col2)) {
                $lastLoc  = $col1;
                $lastDept = $col2;
                $secKey   = $currentGroup . ' - ' . $col2;

                if (!isset($parsedSections[$secKey])) {
                    $parsedSections[$secKey] = [
                        'group'       => $currentGroup,
                        'dept_raw'    => $col2,
                        'locations'   => [],
                    ];
                }

                $pjas = [];
                if (!empty($col4)) {
                    $cleanPja = trim(preg_replace('/^[·\s\-\*\•\x{00A0}]+/u', '', $col4));
                    if (!empty($cleanPja)) {
                        $pjas[] = $cleanPja;
                    }
                }

                // Cek apakah lokasi ini sudah ada di section ini (seperti baris duplikat beda PJA)
                $existingIdx = null;
                foreach ($parsedSections[$secKey]['locations'] as $idx => $locItem) {
                    if ($locItem['name'] === $col1) {
                        $existingIdx = $idx;
                        break;
                    }
                }

                // Disambiguasi nama jika lokasi sama ada di departemen berbeda
                $locDisplayName = $col1;
                if ($col1 === 'Workshop dan Facilities Contractor GA') {
                    $locDisplayName = ($currentGroup === 'PORT TUHUP')
                        ? 'Workshop dan Facilities Contractor GA (Tuhup)'
                        : 'Workshop dan Facilities Contractor GA (DemoCamp Village)';
                }

                if ($existingIdx !== null) {
                    // Gabungkan PJA ke lokasi yang sudah ada
                    foreach ($pjas as $p) {
                        if (!in_array($p, $parsedSections[$secKey]['locations'][$existingIdx]['pjas'])) {
                            $parsedSections[$secKey]['locations'][$existingIdx]['pjas'][] = $p;
                        }
                    }
                } else {
                    $parsedSections[$secKey]['locations'][] = [
                        'name' => $locDisplayName,
                        'pjas' => $pjas,
                    ];
                }
            }
        }

        $this->info("Ditemukan " . count($parsedSections) . " Section yang akan diproses.");

        if ($isDryRun) {
            $this->warn("=== MODE DRY RUN (Data tidak disimpan ke database) ===");
        }

        $dbDepts = Department::all()->keyBy('name');
        $allUsers = User::all();
        $managerMap = AreaManager::all()->keyBy('user_id');
        $locationMap = AreaLocation::all()->keyBy('name');

        $resolveUser = function ($rawName) use ($userAlias, $allUsers) {
            $name = $userAlias[$rawName] ?? $rawName;
            $name = trim(preg_replace('/\s+/', ' ', $name));

            $u = $allUsers->first(fn($user) => strcasecmp($user->name, $name) === 0);
            if ($u) return $u;

            $u = $allUsers->first(fn($user) => stripos($user->name, $name) !== false);
            if ($u) return $u;

            $parts = explode(' ', $name);
            if (count($parts) > 1) {
                $firstTwo = $parts[0] . ' ' . $parts[1];
                $u = $allUsers->first(fn($user) => stripos($user->name, $firstTwo) !== false);
                if ($u) return $u;
            }

            return null;
        };

        $createdLocations = 0;
        $createdManagers  = 0;
        $createdSections  = 0;

        DB::beginTransaction();

        try {
            foreach ($parsedSections as $secName => $secData) {
                $targetDeptName = $deptMap[$secData['dept_raw']] ?? $secData['dept_raw'];
                $dept = $dbDepts->get($targetDeptName);

                if (!$dept) {
                    $this->error("Departemen '{$targetDeptName}' tidak ditemukan di database!");
                    continue;
                }

                // 1. Buat / Ambil Section
                $section = Section::firstOrNew(['name' => $secName]);
                if (!$section->exists) {
                    $section->id = (string) Str::uuid();
                    $createdSections++;
                }
                $section->department_id = $dept->id;
                if (!$isDryRun) {
                    $section->save();
                }

                $sectionLocationIds = [];
                $sectionManagerIds  = [];

                foreach ($secData['locations'] as $locItem) {
                    $locName = $locItem['name'];

                    // 2. Buat / Ambil AreaLocation
                    if (!isset($locationMap[$locName])) {
                        $areaLoc = new AreaLocation([
                            'name' => $locName,
                            'department_id' => $dept->id,
                        ]);
                        $areaLoc->id = (string) Str::uuid();
                        $createdLocations++;
                        if (!$isDryRun) {
                            $areaLoc->save();
                        }
                        $locationMap[$locName] = $areaLoc;
                    } else {
                        $areaLoc = $locationMap[$locName];
                        if (!$areaLoc->department_id && !$isDryRun) {
                            $areaLoc->update(['department_id' => $dept->id]);
                        }
                    }

                    $sectionLocationIds[] = $areaLoc->id;

                    // 3. Proses PJA (AreaManager)
                    foreach ($locItem['pjas'] as $rawPja) {
                        $user = $resolveUser($rawPja);

                        if (!$user && !$isDryRun) {
                            // Buat user placeholder jika belum ada
                            $emailPrefix = Str::slug($rawPja, '.');
                            $user = User::create([
                                'id'       => (string) Str::uuid(),
                                'name'     => $rawPja,
                                'email'    => "{$emailPrefix}@demomining.com",
                                'password' => bcrypt(Str::random(16)),
                                'role'     => 'user',
                                'is_active'=> true,
                            ]);
                            $allUsers->push($user);
                            $this->line(" [USER CREATED] Dibuat user baru untuk PJA: {$rawPja}");
                        }

                        if ($user) {
                            if (!isset($managerMap[$user->id])) {
                                $areaMgr = new AreaManager(['user_id' => $user->id]);
                                $areaMgr->id = (string) Str::uuid();
                                $createdManagers++;
                                if (!$isDryRun) {
                                    $areaMgr->save();
                                }
                                $managerMap[$user->id] = $areaMgr;
                            } else {
                                $areaMgr = $managerMap[$user->id];
                            }

                            if (!$isDryRun) {
                                // Sinkronisasi relasi lokasi ke manager (area_manager_locations)
                                if (!$areaMgr->areaLocations()->where('area_locations.id', $areaLoc->id)->exists()) {
                                    $areaMgr->areaLocations()->attach($areaLoc->id);
                                }
                            }

                            $sectionManagerIds[] = $areaMgr->id;
                        } else {
                            $this->warn(" [PJA SKIP] Tidak dapat menyelesaikan user: {$rawPja}");
                        }
                    }
                }

                // 4. Sinkronisasi relasi Section
                if (!$isDryRun) {
                    $section->areaLocations()->syncWithoutDetaching(array_unique($sectionLocationIds));
                    $section->areaManagers()->syncWithoutDetaching(array_unique($sectionManagerIds));
                }

                $this->line(" [SECTION] {$secName} -> " . count(array_unique($sectionLocationIds)) . " lokasi, " . count(array_unique($sectionManagerIds)) . " manager.");
            }

            if ($isDryRun) {
                DB::rollBack();
                $this->info(PHP_EOL . "Dry run selesai. Rencana pembuatan/sinkronisasi:");
                $this->info(" - Section: {$createdSections} baru (" . count($parsedSections) . " total)");
                $this->info(" - Area Location: {$createdLocations} baru");
                $this->info(" - Area Manager: {$createdManagers} baru");
            } else {
                DB::commit();
                $this->info(PHP_EOL . "Import berhasil diselesaikan!");
                $this->info(" - Total Section terhubung: " . count($parsedSections));
                $this->info(" - Total Area Location di DB: " . AreaLocation::count());
                $this->info(" - Total Area Manager di DB: " . AreaManager::count());
            }

            return Command::SUCCESS;
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error("Error saat import: " . $e->getMessage());
            $this->error($e->getTraceAsString());
            return Command::FAILURE;
        }
    }
}
