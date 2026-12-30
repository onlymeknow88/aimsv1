<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $tables = ['document_system_documents', 'jsa_documents', 'ptw_documents'];

        foreach ($tables as $tableName) {
            if (Schema::hasTable($tableName)) {
                if (!Schema::hasColumn($tableName, 'business_process_id')) {
                    Schema::table($tableName, function (Blueprint $table) {
                        $table->uuid('business_process_id')->nullable()->after('department_id');
                    });
                }

                // Copy existing department_id (which holds business process IDs) to business_process_id
                DB::table($tableName)
                    ->whereNotNull('department_id')
                    ->update([
                        'business_process_id' => DB::raw('department_id'),
                        'department_id'       => null,
                    ]);

                // Add foreign key constraint to business_processes table
                Schema::table($tableName, function (Blueprint $table) {
                    $table->foreign('business_process_id')
                        ->references('id')
                        ->on('business_processes')
                        ->onDelete('set null');
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tables = ['document_system_documents', 'jsa_documents', 'ptw_documents'];

        foreach ($tables as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'business_process_id')) {
                // Restore business_process_id back to department_id
                DB::table($tableName)
                    ->whereNotNull('business_process_id')
                    ->update([
                        'department_id' => DB::raw('business_process_id'),
                    ]);

                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropForeign(['business_process_id']);
                    $table->dropColumn('business_process_id');
                });
            }
        }
    }
};
