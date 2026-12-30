<?php

namespace App\Console\Commands;

use App\Services\EmpDbSyncService;
use Illuminate\Console\Command;

class SyncEmpDbCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'empdb:sync {--last-sync= : Override LastSync timestamp e.g. 2024-09-30T00:00:00}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sinkronisasi data karyawan dan departemen dari EMPDB ke basis data AIMS';

    /**
     * Execute the console command.
     */
    public function handle(EmpDbSyncService $service): int
    {
        $this->info('Memulai sinkronisasi data karyawan dan departemen dari EMPDB...');

        $customLastSync = $this->option('last-sync');

        try {
            $result = $service->sync(lastSync: $customLastSync);

            $this->info('Sinkronisasi selesai!');
            $this->line("Total Diterima     : " . ($result['total_fetched'] ?? $result['total'] ?? 0));
            $this->line("Total Diproses     : " . ($result['total_processed'] ?? $result['total'] ?? 0));
            $this->line("Users Dibuat       : " . ($result['users_created'] ?? $result['created'] ?? 0));
            $this->line("Users Diperbarui   : " . ($result['users_updated'] ?? $result['updated'] ?? 0));
            $this->line("Employees Dibuat   : " . ($result['employees_created'] ?? $result['created'] ?? 0));
            $this->line("Employees Diperbarui: " . ($result['employees_updated'] ?? $result['updated'] ?? 0));
            $this->line("Departments Dibuat : " . ($result['departments_created'] ?? 0));
            $this->line("Departments Terhubung: " . ($result['departments_linked'] ?? 0));
            $this->line("Dikecualikan (Luar): " . ($result['excluded'] ?? 0));
            $this->line("Gagal              : " . ($result['failed'] ?? 0));
            $this->line("Durasi             : {$result['duration_sec']} detik");
            $this->line("LastSync Baru      : {$result['last_sync']}");

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error('Sinkronisasi gagal: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
