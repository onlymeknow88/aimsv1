<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pica_documents', function (Blueprint $table) {
            if (!Schema::hasColumn('pica_documents', 'department_id')) {
                $table->uuid('department_id')->nullable()->after('company_id');
                $table->foreign('department_id')->references('id')->on('departments')
                    ->nullOnDelete()->cascadeOnUpdate();
            }
        });
    }

    public function down(): void
    {
        Schema::table('pica_documents', function (Blueprint $table) {
            if (Schema::hasColumn('pica_documents', 'department_id')) {
                $table->dropForeign(['department_id']);
                $table->dropColumn('department_id');
            }
        });
    }
};
