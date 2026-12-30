<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            if (Schema::hasColumn('departments', 'document_code')) {
                $table->dropUnique('departments_document_code_unique');
                $table->dropColumn('document_code');
            }
            if (Schema::hasColumn('departments', 'code')) {
                $table->dropColumn('code');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->string('code')->nullable()->after('head_id');
            $table->string('document_code')->unique()->nullable()->after('code');
        });
    }
};
