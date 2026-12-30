<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Parity newaims create_audit_sub_criteria_locations_table:
     * kolom NCR per-lokasi (fix_recommendation + 12 kolom non-confirmance).
     * Kolom fiktif (max/tooltip/category_uncheck/isConfirm) SENGAJA tidak
     * dibuat — itu bug hydrate di newaims Smkp/CriteriaAudit/Detail.php:64-69.
     */
    public function up(): void
    {
        Schema::table('audit_sub_criteria_locations', function (Blueprint $table) {
            if (!Schema::hasColumn('audit_sub_criteria_locations', 'fix_recommendation')) {
                $table->text('fix_recommendation')->nullable()->after('description');
            }
            if (!Schema::hasColumn('audit_sub_criteria_locations', 'non_confirmance_number')) {
                $table->string('non_confirmance_number')->nullable()->after('fix_recommendation');
                $table->text('problem_description')->nullable()->after('non_confirmance_number');
                $table->text('area_location_department')->nullable()->after('problem_description');
                $table->text('proof')->nullable()->after('area_location_department');
                $table->text('non_confirmance_description')->nullable()->after('proof');
                $table->string('category')->nullable()->after('non_confirmance_description');
                $table->date('due_date')->nullable()->after('category');
                $table->uuid('audit_team_id')->nullable()->after('due_date');
                $table->date('auditor_date')->nullable()->after('audit_team_id');
                $table->string('auditee')->nullable()->after('auditor_date');
                $table->date('auditee_date')->nullable()->after('auditee');
                $table->text('root_cause_investigation')->nullable()->after('auditee_date');
                $table->text('fix_action')->nullable()->after('root_cause_investigation');
            }
        });
    }

    public function down(): void
    {
        Schema::table('audit_sub_criteria_locations', function (Blueprint $table) {
            $drop = [];
            foreach (['fix_recommendation', 'non_confirmance_number', 'problem_description', 'area_location_department', 'proof', 'non_confirmance_description', 'category', 'due_date', 'audit_team_id', 'auditor_date', 'auditee', 'auditee_date', 'root_cause_investigation', 'fix_action'] as $col) {
                if (Schema::hasColumn('audit_sub_criteria_locations', $col)) {
                    $drop[] = $col;
                }
            }
            if (!empty($drop)) {
                $table->dropColumn($drop);
            }
        });
    }
};
