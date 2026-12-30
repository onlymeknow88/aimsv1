<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('field_leaderships', function (Blueprint $table) {
            if (!Schema::hasColumn('field_leaderships', 'fl_number')) {
                $table->string('fl_number', 50)->nullable()->unique()->after('id');
            }
            if (!Schema::hasColumn('field_leaderships', 'return_origin')) {
                $table->string('return_origin', 20)->nullable()->after('closed_at');
            }
            if (!Schema::hasColumn('field_leaderships', 'return_target')) {
                $table->string('return_target', 20)->nullable()->after('return_origin');
            }
        });
    }

    public function down(): void
    {
        Schema::table('field_leaderships', function (Blueprint $table) {
            if (Schema::hasColumn('field_leaderships', 'fl_number')) {
                $table->dropColumn('fl_number');
            }
            if (Schema::hasColumn('field_leaderships', 'return_origin')) {
                $table->dropColumn('return_origin');
            }
            if (Schema::hasColumn('field_leaderships', 'return_target')) {
                $table->dropColumn('return_target');
            }
        });
    }
};
