<?php

namespace Modules\Audit\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Audit\Entities\AuditMasterCriteria;
use Modules\Audit\Entities\AuditMasterSubCriteria;

/**
 * Impor ISI master kriteria dari seeder newaims ke tabel master aimsv3.
 *
 * Sumber: env AUDIT_MASTER_SOURCE (default: repo newaims di sebelah repo ini).
 * Aturan penomoran + points direplika persis dari newaims
 * AuditMasterCriteriaSeeder (roman/arabic, offset, tooltips → list_points).
 * Idempoten (firstOrCreate per judul; points dilewati bila sudah ada).
 */
class AuditMasterCriteriaContentSeeder extends Seeder
{
    public function run(): void
    {
        $source = env(
            'AUDIT_MASTER_SOURCE',
            base_path('../newaims/Modules/Audit/Database/Seeders/AuditMasterCriteriaSeeder.php')
        );
        if (!is_file($source)) {
            $this->command->warn("AuditMasterCriteriaContentSeeder: sumber tidak ada ({$source}), lewati.");
            return;
        }

        $code = file_get_contents($source);
        $sections = [
            // var => [category, numbering, offset]
            'criteria' => ['SMKP', 'roman', 1],
            'criteriaISO45001' => ['ISO45001', 'roman', 4],
            'criteriaSMK3' => ['SMK3', 'arabic', 1],
            'criteriaISO9001' => ['ISO9001', 'arabic', 4],
            'criteriaISO14001' => ['ISO14001', 'arabic', 4],
        ];

        foreach ($sections as $var => [$category, $numbering, $offset]) {
            $array = $this->extractArray($code, $var);
            if ($array === null) {
                $this->command->warn("Section \${$var} tidak ketemu, lewati.");
                continue;
            }
            $base = $this->num($numbering, $offset);
            foreach (array_values($array) as $i => $node) {
                $prefix = $this->num($numbering, $offset + $i);
                $this->importCriteria($node, $category, $prefix, $base);
            }
            $this->command->info("Master {$category}: " . count($array) . ' kriteria.');
        }
    }

    private function importCriteria(array $node, string $category, string $prefix, string $base): void
    {
        $master = AuditMasterCriteria::firstOrCreate(
            ['title' => $prefix . ' ' . ($node['title'] ?? ''), 'audit_category' => $category],
            [
                'id' => (string) Str::uuid(),
                'subtitle' => $node['subtitle'] ?? null,
                'element_value' => $node['element_value'] ?? null,
            ]
        );
        foreach (array_values($node['subs'] ?? []) as $j => $sub) {
            $this->importSub($sub, $master->id, null, $prefix . '.' . ($j + 1), $category);
        }
    }

    private function importSub(array $node, string $masterId, ?string $parentId, string $prefix, string $category): void
    {
        $data = [
            'title' => $prefix . ' ' . ($node['title'] ?? ''),
            'has_point' => (bool) ($node['has_point'] ?? false),
            'max_point' => $node['max_point'] ?? null,
            'target_point' => $node['target_point'] ?? null,
            'smk3_level' => isset($node['smk3_level']) ? (string) $node['smk3_level'] : null,
        ];
        if ($parentId === null) {
            $sub = AuditMasterSubCriteria::firstOrCreate(
                ['title' => $data['title'], 'audit_master_criteria_id' => $masterId],
                array_merge(['id' => (string) Str::uuid()], $data)
            );
        } else {
            $sub = AuditMasterSubCriteria::firstOrCreate(
                ['title' => $data['title'], 'parent_id' => $parentId],
                array_merge(['id' => (string) Str::uuid(), 'audit_master_criteria_id' => $masterId], $data)
            );
        }
        $this->importPoints($sub, $node);

        // Kunci per key sendiri-sendiri persis newaims (subs bernomor,
        // criteria tanpa nomor).
        foreach (['subs', 'criteria'] as $key) {
            $k = 0;
            foreach (array_values($node[$key] ?? []) as $child) {
                $k++;
                $childPrefix = $key === 'subs' ? $prefix . '.' . $k : null;
                $this->importSubChild($child, $masterId, $sub->id, $childPrefix, $category);
            }
        }
    }

    private function importSubChild(array $node, string $masterId, string $parentId, ?string $prefix, string $category): void
    {
        // Rekursif penuh (ISO mencapai 5 level); 'criteria' selalu tanpa nomor.
        $title = $prefix !== null ? $prefix . ' ' . ($node['title'] ?? '') : ($node['title'] ?? '');
        $sub = AuditMasterSubCriteria::firstOrCreate(
            ['title' => $title, 'parent_id' => $parentId],
            [
                'id' => (string) Str::uuid(),
                'audit_master_criteria_id' => $masterId,
                'has_point' => (bool) ($node['has_point'] ?? false),
                'max_point' => $node['max_point'] ?? null,
                'target_point' => $node['target_point'] ?? null,
                'smk3_level' => isset($node['smk3_level']) ? (string) $node['smk3_level'] : null,
            ]
        );
        $this->importPoints($sub, $node);

        foreach (['subs', 'criteria'] as $key) {
            $k = 0;
            foreach (array_values($node[$key] ?? []) as $child) {
                $k++;
                $this->importSubChild($child, $masterId, $sub->id, $key === 'subs' ? $prefix . '.' . $k : null, $category);
            }
        }
    }

    private function importPoints(AuditMasterSubCriteria $sub, array $node): void
    {
        if (!$sub->has_point) return;
        if ($sub->listPoints()->exists()) return;
        if (($sub->max_point ?? 0) > 0) {
            $max = (int) $sub->max_point + 1;
            for ($i = 0; $i < $max; $i++) {
                $sub->listPoints()->create([
                    'point' => $i,
                    'tooltip' => $node['tooltips'][$i] ?? null,
                ]);
            }
        }
        if ($sub->target_point === null) {
            $sub->listPoints()->create(['point' => null, 'tooltip' => null]);
        }
    }

    private function num(string $numbering, int $n): string
    {
        if ($numbering === 'roman') {
            $map = [[10, 'X'], [9, 'IX'], [5, 'V'], [4, 'IV'], [1, 'I']];
            $out = '';
            foreach ($map as [$v, $s]) {
                while ($n >= $v) {
                    $out .= $s;
                    $n -= $v;
                }
            }
            return $out;
        }
        return (string) $n;
    }

    /**
     * Ambil literal array `$var = [...];` dari source lalu eval aman
     * (hanya literal: string/angka/array/null/boolean).
     */
    private function extractArray(string $code, string $var): ?array
    {
        $pos = strpos($code, '$' . $var . ' =');
        if ($pos === false) {
            $pos = strpos($code, '$' . $var . '=');
            if ($pos === false) return null;
        }
        $start = strpos($code, '[', $pos);
        if ($start === false) return null;

        $len = strlen($code);
        $depth = 0;
        $inS = false;
        $inD = false;
        for ($i = $start; $i < $len; $i++) {
            $ch = $code[$i];
            if ($inS) {
                if ($ch === '\\') {
                    $i++;
                    continue;
                }
                if ($ch === "'") $inS = false;
                continue;
            }
            if ($inD) {
                if ($ch === '\\') {
                    $i++;
                    continue;
                }
                if ($ch === '"') $inD = false;
                continue;
            }
            if ($ch === "'") {
                $inS = true;
                continue;
            }
            if ($ch === '"') {
                $inD = true;
                continue;
            }
            if ($ch === '/' && ($code[$i + 1] ?? '') === '/') {
                while ($i < $len && $code[$i] !== "\n") $i++;
                continue;
            }
            if ($ch === '[') $depth++;
            if ($ch === ']') {
                $depth--;
                if ($depth === 0) {
                    $literal = substr($code, $start, $i - $start + 1);
                    $data = eval('return ' . $literal . ';');
                    return is_array($data) ? $data : null;
                }
            }
        }
        return null;
    }
}
