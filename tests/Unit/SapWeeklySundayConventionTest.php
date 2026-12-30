<?php

namespace Tests\Unit;

use Carbon\Carbon;
use Modules\FieldLeadership\App\Services\SapWeeklyCounter;
use Tests\TestCase;

class SapWeeklySundayConventionTest extends TestCase
{
    /**
     * Test 1: Penomoran pekan tahun 2026 berbasis Minggu–Sabtu:
     * - 01 Jan 2026 (Kamis) s/d 03 Jan 2026 (Sabtu) = Week 1
     * - 04 Jan 2026 (Minggu) s/d 10 Jan 2026 (Sabtu) = Week 2
     * - 11 Jan 2026 (Minggu) s/d 17 Jan 2026 (Sabtu) = Week 3
     */
    public function test_sunday_based_week_calculation_in_2026(): void
    {
        $thuJan1 = Carbon::parse('2026-01-01');
        $satJan3 = Carbon::parse('2026-01-03');
        $sunJan4 = Carbon::parse('2026-01-04');
        $satJan10 = Carbon::parse('2026-01-10');
        $sunJan11 = Carbon::parse('2026-01-11');

        $this->assertSame(1, SapWeeklyCounter::getWeekNumber($thuJan1), '01 Jan (Kamis) harus Week 1');
        $this->assertSame(1, SapWeeklyCounter::getWeekNumber($satJan3), '03 Jan (Sabtu) harus Week 1');
        $this->assertSame(2, SapWeeklyCounter::getWeekNumber($sunJan4), '04 Jan (Minggu) harus Week 2');
        $this->assertSame(2, SapWeeklyCounter::getWeekNumber($satJan10), '10 Jan (Sabtu) harus Week 2');
        $this->assertSame(3, SapWeeklyCounter::getWeekNumber($sunJan11), '11 Jan (Minggu) harus Week 3');
    }

    /**
     * Test 2: Rentang tanggal awal (Minggu) dan akhir (Sabtu) untuk suatu week number.
     */
    public function test_get_week_date_range_starts_on_sunday_and_ends_on_saturday(): void
    {
        // Week 1 tahun 2026: 01 Jan 2026 s/d 03 Jan 2026
        $rangeW1 = SapWeeklyCounter::getWeekDateRange(2026, 1);
        $this->assertSame('2026-01-01', $rangeW1['start_date']);
        $this->assertSame('2026-01-03', $rangeW1['end_date']);

        // Week 2 tahun 2026: 04 Jan 2026 (Minggu) s/d 10 Jan 2026 (Sabtu)
        $rangeW2 = SapWeeklyCounter::getWeekDateRange(2026, 2);
        $this->assertSame('2026-01-04', $rangeW2['start_date']);
        $this->assertSame('2026-01-10', $rangeW2['end_date']);

        // Hari awal Week 2 harus hari Minggu (dayOfWeek == 0)
        $this->assertSame(0, Carbon::parse($rangeW2['start_date'])->dayOfWeek);
        // Hari akhir Week 2 harus hari Sabtu (dayOfWeek == 6)
        $this->assertSame(6, Carbon::parse($rangeW2['end_date'])->dayOfWeek);
    }

    /**
     * Test 3: Akhir tahun (Desember) konsisten berada pada week penutup (Week 53 untuk 2026).
     */
    public function test_december_end_of_year_week_number(): void
    {
        $sunDec27 = Carbon::parse('2026-12-27');
        $thuDec31 = Carbon::parse('2026-12-31');

        $this->assertSame(53, SapWeeklyCounter::getWeekNumber($sunDec27), '27 Des (Minggu) harus Week 53');
        $this->assertSame(53, SapWeeklyCounter::getWeekNumber($thuDec31), '31 Des (Kamis) harus Week 53');
    }

    /**
     * Test 4: Kalender bulanan kehadiran (Attendance) diawali dari hari Minggu dan diakhiri hari Sabtu.
     */
    public function test_attendance_calendar_days_starts_on_sunday_and_ends_on_saturday(): void
    {
        $controller = new \Modules\FieldLeadership\Http\Controllers\Api\FieldLeadershipSapAttendanceApiController();
        $reflector = new \ReflectionMethod($controller, 'buildCalendarGrid');
        $reflector->setAccessible(true);

        // Januari 2026: Tgl 1 adalah Kamis, sehingga hari pertama grid kalender harus hari Minggu (28 Des 2025)
        $daysJan2026 = $reflector->invoke($controller, 2026, 1);
        $this->assertNotEmpty($daysJan2026);

        $firstGridDay = $daysJan2026[0];
        $this->assertSame(0, $firstGridDay['day_of_week'], 'Hari pertama grid kalender harus hari Minggu (0)');
        $this->assertSame('Min', $firstGridDay['day_name'], 'Nama hari pertama harus Min');

        // Tgl 31 Jan 2026 adalah Sabtu, sehingga hari terakhir grid kalender harus hari Sabtu (31 Jan 2026)
        $lastGridDay = end($daysJan2026);
        $this->assertSame(6, $lastGridDay['day_of_week'], 'Hari terakhir grid kalender harus hari Sabtu (6)');
        $this->assertSame('Sab', $lastGridDay['day_name'], 'Nama hari terakhir harus Sab');
    }
}
