<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audits', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('audit_category');
            $table->uuid('company_id')->nullable();
            $table->string('audit_number')->unique();
            $table->string('audit_type')->nullable();
            $table->string('title');
            $table->string('smk3_level')->nullable();
            $table->string('smk3_level_text')->nullable();
            $table->date('start_at')->nullable();
            $table->date('end_at')->nullable();
            $table->string('status')->default('Draft');
            $table->timestamps();
            $table->foreign('company_id')->references('id')->on('companies')->nullOnDelete()->cascadeOnUpdate();
        });

        Schema::create('audit_team_roles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('audit_teams', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('audit_id');
            $table->uuid('audit_team_role_id')->nullable();
            $table->string('name');
            $table->string('registration_number')->nullable();
            $table->timestamps();
            $table->foreign('audit_id')->references('id')->on('audits')->cascadeOnDelete()->cascadeOnUpdate();
        });

        Schema::create('audit_evaluators', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('audit_id');
            $table->uuid('user_id')->nullable();
            $table->timestamps();
            $table->foreign('audit_id')->references('id')->on('audits')->cascadeOnDelete()->cascadeOnUpdate();
        });

        Schema::create('audit_plans', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('audit_id');
            $table->string('status')->default('Draft');
            $table->timestamps();
            $table->foreign('audit_id')->references('id')->on('audits')->cascadeOnDelete()->cascadeOnUpdate();
        });

        Schema::create('audit_plan_details', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('audit_plan_id');
            $table->text('audit_scope')->nullable();
            $table->text('audit_criteria_reference')->nullable();
            $table->text('purpose')->nullable();
            $table->text('address')->nullable();
            $table->text('site_address')->nullable();
            $table->text('relevant_document')->nullable();
            $table->text('facility')->nullable();
            $table->text('reporting_distribution')->nullable();
            $table->timestamps();
            $table->foreign('audit_plan_id')->references('id')->on('audit_plans')->cascadeOnDelete()->cascadeOnUpdate();
        });

        Schema::create('audit_implementation_activities', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('audit_id');
            $table->timestamps();
            $table->foreign('audit_id')->references('id')->on('audits')->cascadeOnDelete()->cascadeOnUpdate();
        });

        Schema::create('audit_implementation_activity_details', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('audit_implementation_activity_id');
            $table->date('date')->nullable();
            $table->timestamps();
            $table->foreign('audit_implementation_activity_id', 'audit_impl_act_det_act_fk')->references('id')->on('audit_implementation_activities')->cascadeOnDelete()->cascadeOnUpdate();
        });

        Schema::create('audit_implementation_activity_detail_schedules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('audit_implementation_activity_detail_id');
            $table->string('start_time')->nullable();
            $table->string('end_time')->nullable();
            $table->string('schedule_activity_type')->nullable();
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->string('location')->nullable();
            $table->text('method')->nullable();
            $table->text('auditor')->nullable();
            $table->string('auditee')->nullable();
            $table->timestamps();
            $table->foreign('audit_implementation_activity_detail_id', 'audit_impl_sched_det_fk')->references('id')->on('audit_implementation_activity_details')->cascadeOnDelete()->cascadeOnUpdate();
        });

        Schema::create('audit_schedule_auditors', function (Blueprint $table) {
            $table->uuid('schedule_id');
            $table->uuid('audit_team_id');
            $table->primary(['schedule_id', 'audit_team_id']);
        });

        Schema::create('audit_schedule_sub_criteria', function (Blueprint $table) {
            $table->uuid('schedule_id');
            $table->uuid('audit_sub_criteria_id');
            $table->primary(['schedule_id', 'audit_sub_criteria_id']);
        });

        Schema::create('audit_locations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('audit_id');
            $table->string('location');
            $table->timestamps();
            $table->foreign('audit_id')->references('id')->on('audits')->cascadeOnDelete()->cascadeOnUpdate();
        });

        foreach (['audit_notice_letters', 'audit_response_audits', 'audit_report_results', 'audit_opening_attendances', 'audit_closing_attendances', 'audit_another_attachments'] as $docTable) {
            Schema::create($docTable, function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('audit_id');
                $table->string('original_name');
                $table->string('url');
                $table->text('blob_url')->nullable();
                $table->string('size')->nullable();
                $table->string('status')->default('Submitted');
                $table->timestamps();
                $table->foreign('audit_id')->references('id')->on('audits')->cascadeOnDelete()->cascadeOnUpdate();
            });
        }
    }

    public function down(): void
    {
        foreach (['audit_another_attachments', 'audit_closing_attendances', 'audit_opening_attendances', 'audit_report_results', 'audit_response_audits', 'audit_notice_letters'] as $docTable) {
            Schema::dropIfExists($docTable);
        }
        Schema::dropIfExists('audit_locations');
        Schema::dropIfExists('audit_schedule_sub_criteria');
        Schema::dropIfExists('audit_schedule_auditors');
        Schema::dropIfExists('audit_implementation_activity_detail_schedules');
        Schema::dropIfExists('audit_implementation_activity_details');
        Schema::dropIfExists('audit_implementation_activities');
        Schema::dropIfExists('audit_plan_details');
        Schema::dropIfExists('audit_plans');
        Schema::dropIfExists('audit_evaluators');
        Schema::dropIfExists('audit_teams');
        Schema::dropIfExists('audit_team_roles');
        Schema::dropIfExists('audits');
    }
};
