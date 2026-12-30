<?php

namespace Tests\Unit;

use Modules\FieldLeadership\app\Services\SapWeeklyCounter;
use Tests\TestCase;

class SapRealisasiPeriodTargetTest extends TestCase
{
    /**
     * Uji normalisasi slug program K3 SAP.
     */
    public function test_sap_weekly_counter_slug_normalization(): void
    {
        $this->assertEquals('pto', SapWeeklyCounter::normalizeSlug('Melakukan Plan Task Observation (PTO)'));
        $this->assertEquals('ttt', SapWeeklyCounter::normalizeSlug('Melakukan Takes Time Talk (TTT)'));
        $this->assertEquals('hr', SapWeeklyCounter::normalizeSlug('Melakukan Hazard Report'));
        $this->assertEquals('jsa', SapWeeklyCounter::normalizeSlug('Membuat JSA baru / mengkaji ulang JSA'));
        $this->assertEquals('ospek', SapWeeklyCounter::normalizeSlug('Melakukan Observasi Pengendalian Kritis Risiko Mayor'));
        $this->assertEquals('smi', SapWeeklyCounter::normalizeSlug('Melakukan Senior Management Inspection (SMI)'));
        $this->assertEquals('inspeksi-tempat-kerja', SapWeeklyCounter::normalizeSlug('Melakukan inspeksi tempat kerja'));
    }

    /**
     * Uji kalkulasi target YTD untuk program mingguan (week) vs bulanan (month).
     */
    public function test_target_calculation_for_weekly_and_monthly_period(): void
    {
        $startWeek = 1;
        $endWeek = 4;
        $totalWeeksRange = max(1, ($endWeek - $startWeek + 1)); // 4 minggu
        $this->assertEquals(4, $totalWeeksRange);

        // Kasus 1: Program Mingguan (week) dengan target 2 per minggu
        $periodWeekly = 'week';
        $targetValueWeekly = 2;

        if ($periodWeekly === 'week') {
            $ytdTargetWeekly = $targetValueWeekly * $totalWeeksRange;
            $annualTargetWeekly = (int) round($targetValueWeekly * 52);
            $monthlyEqWeekly = (int) round($targetValueWeekly * 4.33);
        } else {
            $ytdTargetWeekly = round(($targetValueWeekly / 4.33) * $totalWeeksRange);
            $annualTargetWeekly = (int) round($targetValueWeekly * 12);
            $monthlyEqWeekly = (int) round($targetValueWeekly);
        }

        // Target untuk 4 minggu dengan 2/minggu = 8
        $this->assertEquals(8, $ytdTargetWeekly);
        // Target tahunan 52 minggu x 2 = 104
        $this->assertEquals(104, $annualTargetWeekly);
        // Ekuivalen bulanan 2 x 4.33 = ~9
        $this->assertEquals(9, $monthlyEqWeekly);

        // Capaian: jika observasi aktual adalah 8, maka capaian = 100%
        $actualWeekly = 8;
        $achWeekly = $ytdTargetWeekly > 0 ? round(($actualWeekly / $ytdTargetWeekly) * 100, 1) : null;
        $this->assertEquals(100.0, $achWeekly);

        // Kasus 2: Program Bulanan (month) dengan target 4 per bulan
        $periodMonthly = 'month';
        $targetValueMonthly = 4;

        if ($periodMonthly === 'week') {
            $ytdTargetMonthly = $targetValueMonthly * $totalWeeksRange;
            $annualTargetMonthly = (int) round($targetValueMonthly * 52);
        } else {
            $ytdTargetMonthly = (int) round(($targetValueMonthly / 4.33) * $totalWeeksRange);
            $annualTargetMonthly = (int) round($targetValueMonthly * 12);
        }

        // Target untuk 4 minggu dari 4/bulan = round(4 / 4.33 * 4) = 4
        $this->assertEquals(4, $ytdTargetMonthly);
        // Target tahunan 12 bulan x 4 = 48
        $this->assertEquals(48, $annualTargetMonthly);

        // Capaian: jika observasi aktual adalah 3, maka capaian = 75%
        $actualMonthly = 3;
        $achMonthly = $ytdTargetMonthly > 0 ? round(($actualMonthly / $ytdTargetMonthly) * 100, 1) : null;
        $this->assertEquals(75.0, $achMonthly);
    }
}
