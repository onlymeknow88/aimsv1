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
        if (Schema::hasTable('sap_daily_rosters')) {
            return;
        }

        Schema::create('sap_daily_rosters', function (Blueprint $table) {
            $table->collation = $this->resolveCollation();

            $table->uuid('id')->primary();
            $table->uuid('employee_id')->index();
            $table->uuid('user_id')->nullable()->index();
            $table->smallInteger('year')->index();
            $table->unsignedTinyInteger('month')->index(); // 1-12
            $table->string('module_slug')->default('field-leadership')->index();
            $table->string('roster_pattern')->nullable(); // '5:2', '8:2', 'custom'
            $table->unsignedTinyInteger('standard_hk')->default(22);
            $table->json('attendance_days'); // {"1":"1", "2":"1", ..., "30":"FB"}
            $table->unsignedTinyInteger('he_count')->default(0); // Sum of '1'
            $table->unsignedTinyInteger('fb_count')->default(0); // Field Break
            $table->unsignedTinyInteger('off_count')->default(0); // Regular Off
            $table->unsignedTinyInteger('sick_count')->default(0); // S
            $table->unsignedTinyInteger('business_trip_count')->default(0); // DL
            $table->decimal('multiplier', 5, 2)->default(1.00);
            $table->text('correction_notes')->nullable();
            $table->uuid('created_by')->nullable();
            $table->uuid('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(
                ['employee_id', 'year', 'month', 'module_slug'],
                'sap_daily_rosters_emp_year_month_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sap_daily_rosters');
    }

    /**
     * Collation tabel employees agar JOIN lintas tabel aman.
     */
    private function resolveCollation(): string
    {
        $fallback = config('database.connections.mysql.collation', 'utf8mb4_unicode_ci');

        try {
            if (!Schema::hasTable('employees')) {
                return $fallback;
            }

            $row = DB::selectOne(
                'SELECT TABLE_COLLATION AS c FROM information_schema.TABLES
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
                ['employees']
            );

            return $row->c ?? $fallback;
        } catch (\Throwable $e) {
            return $fallback;
        }
    }
};
