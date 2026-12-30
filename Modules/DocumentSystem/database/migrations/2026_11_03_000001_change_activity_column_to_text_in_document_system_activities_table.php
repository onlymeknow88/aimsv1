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
        if (Schema::hasTable('document_system_activities') && Schema::hasColumn('document_system_activities', 'activity')) {
            Schema::table('document_system_activities', function (Blueprint $table) {
                $table->text('activity')->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('document_system_activities') && Schema::hasColumn('document_system_activities', 'activity')) {
            Schema::table('document_system_activities', function (Blueprint $table) {
                $table->string('activity', 255)->change();
            });
        }
    }
};
