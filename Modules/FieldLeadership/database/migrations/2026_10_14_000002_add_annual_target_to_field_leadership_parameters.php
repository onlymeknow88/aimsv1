<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('field_leadership_parameters', function (Blueprint $table) {
            if (!Schema::hasColumn('field_leadership_parameters', 'annual_target')) {
                $table->unsignedInteger('annual_target')->nullable()->default(100)->after('max_item_corrective_action');
            }
        });
    }

    public function down(): void
    {
        Schema::table('field_leadership_parameters', function (Blueprint $table) {
            if (Schema::hasColumn('field_leadership_parameters', 'annual_target')) {
                $table->dropColumn('annual_target');
            }
        });
    }
};
