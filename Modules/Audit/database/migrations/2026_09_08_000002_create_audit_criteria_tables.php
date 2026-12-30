<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_criteria_modules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('audit_id');
            $table->timestamps();
            $table->foreign('audit_id')->references('id')->on('audits')->cascadeOnDelete()->cascadeOnUpdate();
        });

        Schema::create('audit_criteria', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('audit_criteria_module_id');
            $table->string('title');
            $table->decimal('element_value', 8, 2)->nullable();
            $table->timestamps();
            $table->foreign('audit_criteria_module_id', 'audit_criteria_mod_fk')->references('id')->on('audit_criteria_modules')->cascadeOnDelete()->cascadeOnUpdate();
        });

        Schema::create('audit_sub_criteria', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('audit_criteria_id');
            $table->uuid('parent_id')->nullable();
            $table->text('title');
            $table->decimal('max_point', 10, 2)->nullable();
            $table->decimal('point', 10, 2)->nullable();
            $table->decimal('target_point', 10, 2)->nullable();
            $table->boolean('has_point')->default(false);
            $table->boolean('excluded')->default(false);
            $table->boolean('is_critical')->default(false);
            $table->boolean('is_critical_done')->default(false);
            $table->string('status')->nullable();
            $table->text('description')->nullable();
            $table->text('system_references')->nullable();
            $table->text('current_system_verification')->nullable();
            $table->timestamps();
            $table->foreign('audit_criteria_id', 'audit_sub_criteria_fk')->references('id')->on('audit_criteria')->cascadeOnDelete()->cascadeOnUpdate();
        });

        Schema::create('audit_sub_criteria_points', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('audit_sub_criteria_id');
            $table->decimal('point', 10, 2)->nullable();
            $table->text('tooltip')->nullable();
            $table->timestamps();
            $table->foreign('audit_sub_criteria_id', 'audit_sub_points_fk')->references('id')->on('audit_sub_criteria')->cascadeOnDelete()->cascadeOnUpdate();
        });

        Schema::create('audit_sub_criteria_locations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('audit_sub_criteria_id');
            $table->uuid('audit_location_id')->nullable();
            $table->decimal('point', 10, 2)->nullable();
            $table->string('status')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_critical')->default(false);
            $table->boolean('is_critical_done')->default(false);
            $table->timestamps();
            $table->foreign('audit_sub_criteria_id', 'audit_sub_loc_sub_fk')->references('id')->on('audit_sub_criteria')->cascadeOnDelete()->cascadeOnUpdate();
        });

        Schema::create('audit_criteria_confirmances', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('audit_sub_criteria_id');
            $table->uuid('audit_team_id')->nullable();
            $table->date('auditor_date')->nullable();
            $table->string('auditee')->nullable();
            $table->date('auditee_date')->nullable();
            $table->text('fix_recommendation')->nullable();
            $table->timestamps();
            $table->foreign('audit_sub_criteria_id', 'audit_confirm_sub_fk')->references('id')->on('audit_sub_criteria')->cascadeOnDelete()->cascadeOnUpdate();
        });

        Schema::create('audit_criteria_non_confirmances', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('audit_sub_criteria_id');
            $table->uuid('audit_team_id')->nullable();
            $table->string('non_confirmance_number')->nullable();
            $table->text('problem_description')->nullable();
            $table->text('area_location_department')->nullable();
            $table->text('proof')->nullable();
            $table->text('non_confirmance_description')->nullable();
            $table->string('category')->nullable();
            $table->date('due_date')->nullable();
            $table->date('auditor_date')->nullable();
            $table->string('auditee')->nullable();
            $table->date('auditee_date')->nullable();
            $table->text('root_cause_investigation')->nullable();
            $table->text('fix_action')->nullable();
            $table->string('status')->default('Open');
            $table->timestamps();
            $table->foreign('audit_sub_criteria_id', 'audit_nonconfirm_sub_fk')->references('id')->on('audit_sub_criteria')->cascadeOnDelete()->cascadeOnUpdate();
        });

        Schema::create('audit_methods', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('audit_sub_criteria_sample_methods', function (Blueprint $table) {
            $table->uuid('audit_sub_criteria_id');
            $table->uuid('audit_method_id');
            $table->text('sample')->nullable();
            $table->primary(['audit_sub_criteria_id', 'audit_method_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_sub_criteria_sample_methods');
        Schema::dropIfExists('audit_methods');
        Schema::dropIfExists('audit_criteria_non_confirmances');
        Schema::dropIfExists('audit_criteria_confirmances');
        Schema::dropIfExists('audit_sub_criteria_locations');
        Schema::dropIfExists('audit_sub_criteria_points');
        Schema::dropIfExists('audit_sub_criteria');
        Schema::dropIfExists('audit_criteria');
        Schema::dropIfExists('audit_criteria_modules');
    }
};
