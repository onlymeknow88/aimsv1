<?php

namespace Modules\FieldLeadership\tests\Feature\Sap;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Feature test pemisahan aktivitas "dibuat sendiri" vs "sebagai anggota tim".
 *
 * LATAR BELAKANG MASALAH
 * ----------------------
 * Sebelumnya kolom PTO/TTT/HR hanya menghitung dokumen yang dibuat sendiri,
 * sementara sel 12 bulan dan kolom Aktual menghitung partisipasi (pembuat
 * ATAU anggota tim). Akibatnya angka di layar tidak bisa dijumlahkan:
 *
 *   Ari Suwarna  → TTT 1, tapi sel Okt 1 + Nov 1 dan Aktual 2
 *   Guntur       → TTT 3, tapi Aktual 6
 *
 * Perbaikan (opsi 3): kedua sudut pandang disajikan terpisah, dan identitasnya
 * dijaga agar selalu:
 *
 *   dibuat + anggota = partisipasi (Aktual tanpa JSA)
 *   jumlah 12 sel bulanan = Aktual
 *
 * ATURAN KERAS (lihat agent/fl_tdd_rules.md):
 * - WAJIB DatabaseTransactions.
 * - DILARANG RefreshDatabase / migrate:fresh / truncate.
 * - Semua data uji memakai tahun 2037 agar tidak bertabrakan dengan data nyata.
 */
class SapActivitySplitTest extends TestCase
{
    use DatabaseTransactions;

    private const TEST_YEAR = 2037;

    private const MONTHS = [
        'january', 'february', 'march', 'april', 'may', 'june',
        'july', 'august', 'september', 'october', 'november', 'december',
    ];

    /** Karyawan yang diuji (pembuat dokumen). */
    private string $employeeId;

    /** Karyawan lain yang menjadi anggota tim. */
    private string $memberId;

    private string $memberUserId;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::create([
            'name'      => 'TDD SAP Split',
            'email'     => 'tdd-sap-split-' . Str::uuid() . '@aims.test',
            'password'  => bcrypt('demo-password'),
            'role'      => 'super_admin',
            'is_active' => true,
        ]);
        $this->actingAs($user);

        $employees = DB::table('employees')
            ->whereNotNull('user_id')
            ->limit(2)
            ->get(['id', 'user_id']);

        if ($employees->count() < 2) {
            $this->markTestSkipped('Butuh minimal 2 karyawan dengan user_id.');
        }

        $this->employeeId   = $employees[0]->id;
        $this->memberId     = $employees[1]->id;
        $this->memberUserId = $employees[1]->user_id;

        $this->purge();
    }

    protected function tearDown(): void
    {
        $this->purge();
        parent::tearDown();
    }

    private function purge(): void
    {
        $flIds = DB::table('field_leaderships')
            ->whereYear('date', self::TEST_YEAR)
            ->pluck('id');

        if ($flIds->isNotEmpty()) {
            DB::table('field_leadership_members')->whereIn('fl_id', $flIds)->delete();
            DB::table('field_leaderships')->whereIn('id', $flIds)->delete();
        }

        DB::table('jsa_documents')->whereYear('doc_created', self::TEST_YEAR)->delete();

        DB::table('sap_employee_grades')->where('year', self::TEST_YEAR)->delete();
        DB::table('sap_monthly')->where('year', self::TEST_YEAR)->delete();
        DB::table('sap_monthly_target')->where('year', self::TEST_YEAR)->delete();
    }

    /**
     * Buat satu dokumen FL.
     *
     * @param  string  $creatorUserId  users.id pembuat (created_by memakai users.id!)
     */
    private function makeFl(string $type, string $date, string $creatorUserId, array $memberIds = []): string
    {
        $id = (string) Str::uuid();

        DB::table('field_leaderships')->insert([
            'id'         => $id,
            'date'       => $date,
            'type'       => $type,
            'status'     => 'On Review PJA',
            'created_by' => $creatorUserId,
            'created_at' => $date . ' 08:00:00',
            'updated_at' => $date . ' 08:00:00',
        ]);

        foreach ($memberIds as $memberId) {
            DB::table('field_leadership_members')->insert([
                'id'          => (string) Str::uuid(),
                'fl_id'       => $id,
                'type'        => 'Internal',
                'employee_id' => $memberId,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
        }

        return $id;
    }

    private function makeJsa(string $date, string $creatorUserId, int $status = 5, bool $obsolete = false): void
    {
        DB::table('jsa_documents')->insert([
            'id'              => (string) Str::uuid(),
            'document_number' => 'JSA-UJI-' . Str::random(6),
            'doc_created'     => $date . ' 09:00:00',
            'created_by'      => $creatorUserId,
            'user_id'         => $creatorUserId,
            'status'          => $status,
            'is_obsolate'     => $obsolete,
            'created_at'      => $date . ' 09:00:00',
            'updated_at'      => $date . ' 09:00:00',
        ]);
    }

    /** Supaya karyawan muncul di matriks (scope: harus punya dasar hitung). */
    private function makeManualTarget(): void
    {
        $data = [
            'id'            => (string) Str::uuid(),
            'employee_id'   => $this->employeeId,
            'year'          => self::TEST_YEAR,
            'module_slug'   => 'field-leadership',
            'total'         => 100,
            'target_source' => 'manual',
            'created_at'    => now(),
            'updated_at'    => now(),
        ];

        foreach (self::MONTHS as $m) {
            $data[$m] = 0;
        }

        DB::table('sap_monthly_target')->insert($data);
    }

    private function matrixRow(): array
    {
        $name = DB::table('employees')->where('id', $this->employeeId)->value('name');

        $res = $this->getJson(
            '/api/field-leadership/sap/matrix?year=' . self::TEST_YEAR
            . '&per_page=100&search=' . urlencode((string) $name)
        );
        $res->assertOk();

        foreach ($res->json('result.data') as $row) {
            if ($row['employee_id'] === $this->employeeId) {
                return $row;
            }
        }

        $this->fail('Karyawan uji tidak muncul di matriks.');
    }

    // ── Pemisahan dibuat vs anggota ──────────────────────────────────────────

    public function test_dokumen_yang_dibuat_sendiri_masuk_kolom_dibuat(): void
    {
        $this->makeManualTarget();

        // created_by memakai users.id milik karyawan uji.
        $userId = DB::table('employees')->where('id', $this->employeeId)->value('user_id');

        $this->makeFl('Planned Task Observation', self::TEST_YEAR . '-03-05', $userId);
        $this->makeFl('Take Time Talk', self::TEST_YEAR . '-03-06', $userId);

        $row = $this->matrixRow();

        $this->assertSame(1, $row['pto'], 'PTO dibuat sendiri harus 1');
        $this->assertSame(1, $row['ttt'], 'TTT dibuat sendiri harus 1');
        $this->assertSame(0, $row['member_total'], 'Tidak ada dokumen sebagai anggota');
    }

    public function test_dokumen_orang_lain_masuk_kolom_anggota(): void
    {
        $this->makeManualTarget();

        // Dokumen dibuat orang lain, karyawan uji hanya anggota tim.
        $this->makeFl(
            'Planned Task Observation',
            self::TEST_YEAR . '-04-10',
            $this->memberUserId,
            [$this->employeeId]
        );

        $row = $this->matrixRow();

        $this->assertSame(0, $row['pto'], 'PTO dibuat sendiri harus 0');
        $this->assertSame(1, $row['pto_member'], 'PTO sebagai anggota harus 1');
    }

    public function test_dokumen_sendiri_tidak_dihitung_dua_kali_saat_juga_anggota(): void
    {
        $this->makeManualTarget();

        $userId = DB::table('employees')->where('id', $this->employeeId)->value('user_id');

        // Kasus nyata: Fadjri membuat dokumen DAN terdaftar sebagai anggotanya.
        $this->makeFl(
            'Planned Task Observation',
            self::TEST_YEAR . '-05-01',
            $userId,
            [$this->employeeId]
        );

        $row = $this->matrixRow();

        $this->assertSame(1, $row['pto'], 'Dibuat sendiri tetap 1');
        $this->assertSame(0, $row['pto_member'], 'Tidak boleh dihitung sebagai anggota juga');
        $this->assertSame(1, $row['actual']['total'], 'Partisipasi tetap 1, bukan 2');
    }

    // ── Invariant: kolom bisa dijumlahkan ────────────────────────────────────

    public function test_dibuat_plus_anggota_plus_jsa_sama_dengan_aktual(): void
    {
        $this->makeManualTarget();

        $userId = DB::table('employees')->where('id', $this->employeeId)->value('user_id');

        // 2 dibuat sendiri + 1 sebagai anggota + 1 JSA.
        $this->makeFl('Planned Task Observation', self::TEST_YEAR . '-06-01', $userId);
        $this->makeFl('Take Time Talk', self::TEST_YEAR . '-06-02', $userId);
        $this->makeFl('Hazard Report', self::TEST_YEAR . '-06-03', $this->memberUserId, [$this->employeeId]);
        $this->makeJsa(self::TEST_YEAR . '-06-04', $userId);

        $row = $this->matrixRow();

        $jumlahKolom = $row['pto'] + $row['ttt'] + $row['hr']
            + $row['pto_member'] + $row['ttt_member'] + $row['hr_member']
            + $row['jsa'];

        $this->assertSame(
            $row['actual']['total'],
            $jumlahKolom,
            'Dibuat + anggota + JSA harus sama dengan Aktual'
        );
        $this->assertSame(4, $row['actual']['total']);
    }

    public function test_jumlah_dua_belas_sel_bulanan_sama_dengan_aktual(): void
    {
        $this->makeManualTarget();

        $userId = DB::table('employees')->where('id', $this->employeeId)->value('user_id');

        // Aktivitas tersebar di beberapa bulan, plus JSA yang dulu tidak
        // masuk sel bulanan sama sekali.
        $this->makeFl('Planned Task Observation', self::TEST_YEAR . '-01-15', $userId);
        $this->makeFl('Take Time Talk', self::TEST_YEAR . '-07-20', $this->memberUserId, [$this->employeeId]);
        $this->makeFl('Hazard Report', self::TEST_YEAR . '-12-05', $userId);
        $this->makeJsa(self::TEST_YEAR . '-09-09', $userId);

        $row = $this->matrixRow();

        $sum = 0;
        foreach (self::MONTHS as $m) {
            $sum += (int) $row['actual'][$m];
        }

        $this->assertSame(
            $row['actual']['total'],
            $sum,
            'Jumlah 12 sel bulanan harus sama dengan Aktual'
        );

        // JSA masuk ke bulan yang benar (September).
        $this->assertSame(1, (int) $row['actual']['september']);
    }

    // ── Aturan JSA tetap berlaku ─────────────────────────────────────────────

    public function test_jsa_belum_approved_tidak_dihitung(): void
    {
        $this->makeManualTarget();

        $userId = DB::table('employees')->where('id', $this->employeeId)->value('user_id');

        $this->makeJsa(self::TEST_YEAR . '-02-01', $userId, 1);   // draft
        $this->makeJsa(self::TEST_YEAR . '-02-02', $userId, 5, true); // approved tapi obsolete

        $row = $this->matrixRow();

        $this->assertSame(0, $row['jsa'], 'Hanya JSA approved & tidak obsolete yang dihitung');
    }
}
