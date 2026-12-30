<?php

namespace App\Services;

use App\Models\AreaLocation;
use App\Models\AreaManager;
use App\Models\Department;
use App\Models\Section;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;

class SectionImportService
{
    /**
     * Import Section, Area Location, dan Area Manager dari file Excel secara all-or-nothing.
     *
     * @throws ValidationException
     */
    public function import(UploadedFile $file): array
    {
        $reader = IOFactory::createReaderForFile($file->getRealPath());
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($file->getRealPath());

        $sheet = $spreadsheet->getSheetByName('Template_Import_Section')
            ?? $spreadsheet->getActiveSheet();

        $rows = $sheet->toArray();

        $departmentsByName = Department::all()
            ->keyBy(fn(Department $d) => mb_strtolower(trim($d->name)));

        $usersByEmail = User::all()
            ->keyBy(fn(User $u) => mb_strtolower(trim($u->email)));

        $parsedRows = [];
        $errors = [];

        // Data dimulai pada baris 5 (index 4), karena baris 4 (index 3) adalah header
        for ($i = 4; $i < count($rows); $i++) {
            $excelRow = $i + 1;
            $row = $rows[$i];

            $deptName = trim((string) ($row[0] ?? ''));
            $sectionName = trim((string) ($row[1] ?? ''));
            $locationName = trim((string) ($row[2] ?? ''));
            $managerEmail = trim((string) ($row[3] ?? ''));

            if ($deptName === '' && $sectionName === '' && $locationName === '' && $managerEmail === '') {
                continue;
            }

            if ($deptName === '') {
                $errors[] = "Baris {$excelRow}: Kolom Department wajib diisi.";
                continue;
            }

            $department = $departmentsByName->get(mb_strtolower($deptName));
            if (!$department) {
                $errors[] = "Baris {$excelRow}: Department '{$deptName}' tidak ditemukan di master data.";
                continue;
            }

            if ($sectionName === '') {
                $errors[] = "Baris {$excelRow}: Kolom Section wajib diisi.";
                continue;
            }

            $user = null;
            if ($managerEmail !== '') {
                $user = $usersByEmail->get(mb_strtolower($managerEmail));
                if (!$user) {
                    $errors[] = "Baris {$excelRow}: User dengan email '{$managerEmail}' tidak ditemukan.";
                    continue;
                }
            }

            $parsedRows[] = [
                'excel_row' => $excelRow,
                'department' => $department,
                'section_name' => $sectionName,
                'location_name' => $locationName,
                'user' => $user,
            ];
        }

        if (empty($parsedRows) && empty($errors)) {
            $errors[] = 'Tidak ada baris data yang dapat diimport (data dimulai dari baris 5).';
        }

        if (!empty($errors)) {
            throw ValidationException::withMessages(['file' => $errors]);
        }

        return DB::transaction(function () use ($parsedRows) {
            $stats = [
                'rows_processed' => 0,
                'sections_created' => 0,
                'locations_created' => 0,
                'managers_created' => 0,
            ];
            $lockErrors = [];

            foreach ($parsedRows as $item) {
                $excelRow = $item['excel_row'];
                /** @var Department $department */
                $department = $item['department'];
                $sectionName = $item['section_name'];
                $locationName = $item['location_name'];
                /** @var User|null $user */
                $user = $item['user'];

                $section = Section::where('department_id', $department->id)
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower($sectionName)])
                    ->first();

                if (!$section) {
                    $section = Section::create([
                        'department_id' => $department->id,
                        'name' => $sectionName,
                    ]);
                    $stats['sections_created']++;
                }

                $location = null;
                if ($locationName !== '') {
                    $location = AreaLocation::whereRaw('LOWER(name) = ?', [mb_strtolower($locationName)])->first();

                    if (!$location) {
                        $location = AreaLocation::create([
                            'name' => $locationName,
                            'department_id' => $department->id,
                        ]);
                        $stats['locations_created']++;
                    } else {
                        // Validasi lock: Area Location tidak boleh terikat pada Department lain
                        $conflictExists = ($location->department_id && $location->department_id !== $department->id)
                            || DB::table('section_area_locations')
                                ->join('sections', 'section_area_locations.section_id', '=', 'sections.id')
                                ->where('section_area_locations.area_location_id', $location->id)
                                ->whereNull('sections.deleted_at')
                                ->where('sections.department_id', '!=', $department->id)
                                ->exists();

                        if ($conflictExists) {
                            $lockErrors[] = "Baris {$excelRow}: Area Location '{$location->name}' sudah terikat pada Departemen lain.";
                            continue;
                        }

                        if (!$location->department_id) {
                            $location->update(['department_id' => $department->id]);
                        }
                    }

                    $section->areaLocations()->syncWithoutDetaching([$location->id]);
                }

                if ($user) {
                    $manager = AreaManager::where('user_id', $user->id)->first();
                    if (!$manager) {
                        $manager = AreaManager::create(['user_id' => $user->id]);
                        $stats['managers_created']++;
                    }

                    if ($location) {
                        $manager->areaLocations()->syncWithoutDetaching([$location->id]);
                    } else {
                        // Jika baris tidak menyebut Area Location, pastikan manager tetap punya minimal 1 lokasi yang sama dengan section
                        $sectionLocIds = $section->areaLocations()->pluck('area_locations.id')->map(fn($id) => (string) $id);
                        $managerLocIds = $manager->areaLocations()->pluck('area_locations.id')->map(fn($id) => (string) $id);

                        if ($managerLocIds->isEmpty() || $managerLocIds->intersect($sectionLocIds)->isEmpty()) {
                            $lockErrors[] = "Baris {$excelRow}: Area Manager '{$user->email}' belum memiliki Area Location yang sesuai dengan Section '{$section->name}'.";
                            continue;
                        }
                    }

                    $section->areaManagers()->syncWithoutDetaching([$manager->id]);

                    if ($manager->areaLocations()->exists()) {
                        $this->ensurePjaReviewerRole((string) $user->id);
                    }
                }

                $stats['rows_processed']++;
            }

            if (!empty($lockErrors)) {
                throw ValidationException::withMessages(['file' => $lockErrors]);
            }

            return $stats;
        });
    }

    private function ensurePjaReviewerRole(string $userId): void
    {
        if (!Schema::hasTable('aims_user_roles')) {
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
}
