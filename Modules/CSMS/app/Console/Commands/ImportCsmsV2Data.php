<?php

namespace Modules\CSMS\App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ImportCsmsV2Data extends Command
{
    protected $signature = 'csms:import-v2
        {--source=aimsv3_csms_staging : Database sumber hasil restore dump AIMS v2}
        {--execute : Tulis ke database tujuan (default hanya simulasi)}
        {--attachments : Impor lampiran checklist (metadata, tanpa file fisik)}
        {--skip-orphan : Lewati checklist yang bidding_id-nya tidak ada di biddings}';

    protected $description = 'Migrasikan data CSMS dari dump AIMS v2 ke schema v3 (UUID master, company/user, nama kolom)';

    private const CRITERIA_MAP = [
        'BIDDING PROCESS'                => 'Bidding',
        'POST KUALIFIKASI'               => 'PostBidding',
        'PERPANJANGAN SERTIFIKASI CSMS'  => 'Renewal',
    ];

    private string $src;

    private array $sourceCompanies = [];

    private array $missingCompanies = [];

    private array $missingUsers = [];

    private array $stats = [
        'companies_created' => 0,
        'users_created'     => 0,
        'biddings'          => 0,
        'biddings_skipped'  => 0,
        'checklists'        => 0,
        'checklists_skipped'=> 0,
        'attachments'       => 0,
        'master_mapped'     => 0,
        'master_unmapped'   => 0,
    ];

    public function handle(): int
    {
        $this->src = (string) $this->option('source');
        $execute  = (bool) $this->option('execute');
        $this->sourceCompanies = $this->loadSourceCompanies();

        if (! $this->sourceExists()) {
            $this->error("Database sumber '{$this->src}' tidak ditemukan di server ini.");
            $this->line('  Buat dulu dengan: mysql -u <user> -p -e "CREATE DATABASE ' . $this->src . ';"');
            $this->line('  Lalu restore:  mysql -u <user> -p ' . $this->src . ' < democoal_aims_backup.sql');
            return self::FAILURE;
        }

        $this->info($execute
            ? 'MODE: EKSEKUSI — data akan ditulis ke ' . config('database.connections.mysql.database')
            : 'MODE: SIMULASI (dry-run) — tidak ada data yang ditulis. Tambahkan --execute untuk.apply.');
        $this->newLine();

        DB::transaction(function () use ($execute) {
            $masterMap   = $this->buildMasterMap();
            $companyMap  = $this->buildCompanyMap();
            $userMap     = $this->buildUserMap();
            $checklistId = [];

            $this->comment('Master checklist: ' . $this->stats['master_mapped'] . ' terpetakan, '
                . $this->stats['master_unmapped'] . ' tidak.');
            $this->comment('Perusahaan: ' . count($companyMap) . ' cocok dengan v3, '
                . count($this->missingCompanies) . ' akan dibuat baru.');
            $this->comment('User: ' . count($userMap) . ' cocok dengan v3, '
                . count($this->missingUsers) . ' akan dibuat baru.');

            foreach ($this->missingCompanies as $n) {
                $this->line("  perusahaan baru: {$n}");
            }
            foreach ($this->missingUsers as $n) {
                $this->line("  user baru: {$n}");
            }

            foreach ($this->sourceBiddings() as $b) {
                $this->importBidding($b, $companyMap, $userMap);
            }

            foreach ($this->sourceChecklists() as $c) {
                $this->importChecklist($c, $masterMap, $checklistId);
            }

            if ($this->option('attachments')) {
                $this->importAttachments($checklistId);
            }
        });

        $this->newLine();
        $this->table(['Metrik', 'Jumlah'], collect($this->stats)->map(
            fn ($v, $k) => [$k, $v]
        )->values()->all());

        if (! $execute) {
            $this->newLine();
            $this->info('Simulasi selesai. Jalankan ulang dengan --execute untuk menerapkan.');
        }

        return self::SUCCESS;
    }

    private function sourceExists(): bool
    {
        return DB::selectOne(
            'SELECT COUNT(*) c FROM information_schema.schemata WHERE schema_name = ?',
            [$this->src]
        )->c > 0;
    }

    /**
     * v2 question_id (bigint 1-84) -> v3 master UUID.
     * Kunci pencocokan: point + ordinal_number + criteria hasil map CRITERIA_MAP.
     */
    private function buildMasterMap(): array
    {
        $v3 = DB::table('csms_master_data_checklists')
            ->get(['id', 'point', 'ordinal_number', 'criteria'])
            ->mapWithKeys(fn ($m) => [$m->point . '|' . $m->ordinal_number . '|' . $m->criteria => $m->id]);

        $map = [];
        foreach ($this->srcQuery('csms_master_data_checklist') as $m) {
            $criteria = self::CRITERIA_MAP[$m->point] ?? null;
            if (! $criteria) {
                continue;
            }
            $key = $m->point . '|' . $m->ordinal_number . '|' . $criteria;
            if (isset($v3[$key])) {
                $map[(string) $m->id] = $v3[$key];
                $this->stats['master_mapped']++;
            } else {
                $this->stats['master_unmapped']++;
                $this->warn("  master v2 #{$m->id} ({$m->point} #{$m->ordinal_number}) tidak ada padanannya di v3");
            }
        }
        return $map;
    }

    /**
     * v2 company id -> v3 company id. Pencocokan dinormalisasi (buang titik/spasi ganda)
     * karena v2 menulis "PT. DemoSite Coal" sedangkan v3 "PT DemoSite Coal".
     *company yang tidak punya pasangan di v3 dicatat agar dibuatkan baru saat import.
     */
    private function buildCompanyMap(): array
    {
        $v3 = [];
        foreach (DB::table('companies')->get(['id', 'company_name']) as $c) {
            $v3[$this->normalizeName($c->company_name)] ??= $c->id;
        }

        $map = [];
        $this->missingCompanies = [];
        foreach ($this->sourceBiddings() as $b) {
            foreach ([$b->ccow_id, $b->company_id] as $id) {
                if ($id && isset($this->sourceCompanies[$id]) && ! isset($map[$id])) {
                    $src = $this->sourceCompanies[$id];
                    $key = $this->normalizeName($src->company_name);
                    if (isset($v3[$key])) {
                        $map[$id] = $v3[$key];
                    } else {
                        $this->missingCompanies[$id] = $src->company_name;
                    }
                }
            }
        }
        return $map;
    }

    /**
     * v2 user id -> v3 user id (cocok nama ternormalisasi).
     * Hanya user yang benar-benar dirujuk biddings yang dipetakan, agar tidak
     *cctreport warehouse user yang tidak relevan.
     */
    private function buildUserMap(): array
    {
        $needed = [];
        foreach ($this->sourceBiddings() as $b) {
            foreach ([$b->maker_id, $b->approved_by] as $id) {
                if ($id) {
                    $needed[$id] = true;
                }
            }
        }

        $v3 = [];
        foreach (DB::table('users')->get(['id', 'name']) as $u) {
            $v3[$this->normalizeName($u->name)] ??= $u->id;
        }

        $map = [];
        $this->missingUsers = [];
        foreach ($this->srcQuery('users') as $u) {
            if (! isset($needed[$u->id])) {
                continue;
            }
            $key = $this->normalizeName($u->name);
            if (isset($v3[$key])) {
                $map[$u->id] = $v3[$key];
            } else {
                $this->missingUsers[$u->id] = $u->name;
            }
        }
        return $map;
    }

    private function loadSourceCompanies(): array
    {
        $out = [];
        foreach ($this->srcQuery('companies') as $c) {
            $out[$c->id] = $c;
        }
        return $out;
    }

    private function sourceBiddings(): array
    {
        return $this->srcQuery('biddings');
    }

    private function sourceChecklists(): array
    {
        $rows = $this->srcQuery('csms_checklists');
        $validParents = $this->existingBiddingIdsFromSource();

        $out = [];
        foreach ($rows as $c) {
            if (! isset($validParents[$c->bidding_id])) {
                $this->stats['checklists_skipped']++;
                continue;
            }
            $out[] = $c;
        }
        if ($this->stats['checklists_skipped'] > 0) {
            $this->comment('  ' . $this->stats['checklists_skipped']
                . ' checklist dilewati karena bidding induknya tidak ada di tabel biddings sumber.');
        }
        return $out;
    }

    private function existingBiddingIdsFromSource(): array
    {
        return array_flip(array_column($this->sourceBiddings(), 'id'));
    }

    private function importBidding(object $b, array $companyMap, array $userMap): void
    {
        $ccowId  = $companyMap[$b->ccow_id]   ?? $this->ensureCompany($b->company_name ?: 'PT. DemoCoal Mineral Indonesia');
        $makerId = $userMap[$b->maker_id]      ?? $this->ensureUser($b->person_in_charge ?: 'Imported V2');

        $criteria = $this->mapCriteria($b->criteria);
        $status   = $b->status ?: 'Draft';
        $license  = $b->license_number ?: ('LIC-V2-' . substr($b->id, 0, 8));

        $exists = DB::table('biddings')->where('id', $b->id)->exists();
        if ($exists) {
            $this->stats['biddings_skipped']++;
            return;
        }

        $row = [
            'id'                 => $b->id,
            'maker_id'           => $makerId,
            'criteria'           => $criteria,
            'classification'     => $b->classification,
            'ccow_id'            => $ccowId,
            'company_id'         => null,
            'pjo_id'             => null,
            'parent_id'          => $b->parent_id,
            'grand_parent_id'    => $b->grand_parent_id,
            'business_entity_id' => $b->business_entity_id,
            'company_name'       => $b->company_name ?: 'Tanpa Nama',
            'address'            => $b->address ?: '-',
            'company_site'       => $b->company_site ?: '-',
            'license_number'     => $license,
            'service_criteria'   => $b->service_criteria ?: '-',
            'person_in_charge'   => $b->person_in_charge,
            'status'             => $status,
            'requested'          => $b->requested,
            'revision'           => $b->revision,
            'published'          => $b->published,
            'approved_by'        => $userMap[$b->approved_by] ?? null,
            'ktt_name'           => null,
            'questionnaire'      => $this->safeJson($b->questionnaire),
            'risk_category'      => $b->risk_category,
            'is_obsolate'        => (int) $b->is_obsolate,
            'csms_doc_number'    => $b->document_number,
            'date'               => $b->date ? substr($b->date, 0, 10) : null,
            'created_at'         => $b->created_at,
            'updated_at'         => $b->updated_at,
        ];

        $this->write('biddings', $row);
        $this->stats['biddings']++;
    }

    private function importChecklist(object $c, array $masterMap, array &$idMap): ?string
    {
        $questionId = $masterMap[(string) $c->question_id] ?? null;
        if (! $questionId) {
            $this->stats['checklists_skipped']++;
            return null;
        }

        $idMap[$c->id] = $c->id; // UUID v2 tidak bentrok dengan v3, pertahankan agar lampiran tetap terpaut
        $newId = $c->id;

        $this->write('csms_checklists', [
            'id'              => $newId,
            'bidding_id'      => $c->bidding_id,
            'question_id'     => $questionId,
            'value'           => $c->value,
            'comment'         => $c->comment,
            'point'           => $c->point,
            'sub_point'       => $c->sub_point,
            'crtiteria'       => $c->crtiteria,
            'legal_base'      => $c->legal_base,
            'note'            => $c->note,
            'ordinal_number'  => $c->ordinal_number,
            'created_at'      => $c->created_at,
            'updated_at'      => $c->updated_at,
        ]);
        $this->stats['checklists']++;

        return $newId;
    }

    private function importAttachments(array $checklistIdMap): void
    {
        foreach ($this->srcQuery('csms_checklist_attachments') as $a) {
            $parent = $a->csms_checklist_id;
            if (! isset($checklistIdMap[$parent])) {
                continue;
            }
            $this->write('csms_checklist_attachments', [
                'id'            => $a->id,
                'checklist_id'  => $checklistIdMap[$parent],
                'file'          => $a->file,
                'blob_url'      => null,
                'blob_response' => null,
                'name'          => $a->name ?: $a->file,
                'type'          => $a->type ?: 'application/octet-stream',
                'size'          => $a->size,
                'created_at'    => $a->created_at,
                'updated_at'    => $a->updated_at,
            ]);
            $this->stats['attachments']++;
        }
    }

    private function ensureCompany(string $name): string
    {
        $key = $this->normalizeName($name);
        $found = DB::table('companies')->where('company_name', $name)->value('id');
        if ($found) {
            return $found;
        }
        $id = (string) Str::uuid();
        $this->write('companies', [
            'id'           => $id,
            'company_name' => $name,
            'type'         => 'CONTRACTOR',
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);
        $this->stats['companies_created']++;
        return $id;
    }

    private function ensureUser(string $name): string
    {
        $found = DB::table('users')->where('name', $name)->value('id');
        if ($found) {
            return $found;
        }
        $id = (string) Str::uuid();
        $this->write('users', [
            'id'         => $id,
            'name'       => $name,
            'email'      => Str::slug($name, '.') . '@import.csms.local',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->stats['users_created']++;
        return $id;
    }

    private function mapCriteria(string $v2): string
    {
        return match (true) {
            stripos($v2, 'post')   !== false => 'PostBidding',
            stripos($v2, 'renew')  !== false => 'Renewal',
            stripos($v2, 'bidding')!== false => 'Bidding',
            default                => $v2 ?: 'Bidding',
        };
    }

    private function safeJson(?string $raw): ?string
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }
        return json_decode($raw, true) === null ? null : $raw;
    }

    private function normalizeName(string $name): string
    {
        $s = strtolower(trim($name));
        $s = str_replace(['.', ',', '-'], ' ', $s);
        return trim(preg_replace('/\s+/', ' ', $s));
    }

    /** Baca seluruh isi sebuah tabel dari database sumber. */
    private function srcQuery(string $table): array
    {
        return DB::connection('mysql')->select("SELECT * FROM `{$this->src}`.`{$table}`");
    }

    private function write(string $table, array $row): void
    {
        if ($this->option('execute')) {
            DB::table($table)->insert($row);
        }
    }
}
