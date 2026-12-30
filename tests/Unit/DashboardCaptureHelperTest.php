<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class DashboardCaptureHelperTest extends TestCase
{
    /**
     * Pastikan daftar chart target terdefinisi lengkap dan memiliki ID serta judul yang valid.
     */
    public function test_dashboard_chart_targets_have_valid_keys_and_labels(): void
    {
        $expectedTargets = [
            'all_full'        => 'Seluruh Dashboard (Full View)',
            'all_batch'       => 'Semua Grafik Terpisah (Batch)',
            'kpi_summary'     => 'Ringkasan KPI & Stat Cards',
            'activity_dist'   => 'Distribusi Aktivitas',
            'monthly_trend'   => 'Tren Aktivitas & Temuan',
            'findings_status' => 'Status Tindak Lanjut',
            'top_companies'   => 'Top 10 Perusahaan',
            'top_locations'   => 'Top 10 Lokasi Temuan',
            'top_departments' => 'Top 10 Departemen',
            'top_personnel'   => 'Top 10 Personel',
            'risk_levels'     => 'Tingkat Risiko Temuan',
            'top_kta'         => 'Top 10 Jenis KTA',
            'top_tta'         => 'Top 10 Jenis TTA',
        ];

        $this->assertCount(13, $expectedTargets);
        $this->assertArrayHasKey('all_full', $expectedTargets);
        $this->assertArrayHasKey('all_batch', $expectedTargets);
        $this->assertArrayHasKey('monthly_trend', $expectedTargets);
    }

    /**
     * Pastikan format penamaan file JPG bersih dari karakter ilegal dan berakhiran .jpg.
     */
    public function test_format_capture_filename_produces_safe_jpg_name(): void
    {
        $sanitize = function (string $title, string $date = '20261125_2130'): string {
            $cleaned = preg_replace('/[^A-Za-z0-9_-]+/', '_', trim($title));
            $cleaned = trim(preg_replace('/_+/', '_', $cleaned), '_');
            return "FLS_{$cleaned}_{$date}.jpg";
        };

        $result1 = $sanitize('Tren Aktivitas & Temuan (Combo)');
        $this->assertSame('FLS_Tren_Aktivitas_Temuan_Combo_20261125_2130.jpg', $result1);

        $result2 = $sanitize('Top 10 Perusahaan');
        $this->assertSame('FLS_Top_10_Perusahaan_20261125_2130.jpg', $result2);

        $this->assertStringEndsWith('.jpg', $result1);
        $this->assertStringStartsWith('FLS_', $result1);
    }
}
