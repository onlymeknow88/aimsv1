<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_implementation_report_modules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('audit_id');
            $table->timestamps();
            $table->foreign('audit_id')->references('id')->on('audits')->cascadeOnDelete()->cascadeOnUpdate();
        });

        Schema::create('audit_implementation_report_details', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('audit_implementation_report_module_id');
            $table->uuid('company_id')->nullable();
            $table->string('permission_type')->nullable();
            $table->string('commodity_type')->nullable();
            $table->integer('total_man_power')->nullable();
            $table->uuid('audit_risk_severity_id')->nullable();
            $table->uuid('audit_man_days_id')->nullable();
            $table->integer('total_auditor')->nullable();
            $table->decimal('man_days', 10, 2)->nullable();
            $table->decimal('adjustment', 10, 2)->nullable();
            $table->decimal('total_man_days', 10, 2)->nullable();
            $table->decimal('first_step_total_man_days', 10, 2)->nullable();
            $table->decimal('second_step_total_man_days', 10, 2)->nullable();
            $table->uuid('head_company_id')->nullable();
            $table->string('appointment_letter_number')->nullable();
            $table->date('letter_date')->nullable();
            $table->uuid('audited_company_id')->nullable();
            $table->date('initial_contact_date')->nullable();
            $table->string('media')->nullable();
            $table->string('auditi_delegation')->nullable();
            $table->string('auditi_delegation_position')->nullable();
            $table->date('determination_of_eligibility_date')->nullable();
            $table->string('eligibility_status')->nullable();
            $table->uuid('adequacy_company_id')->nullable();
            $table->string('evaluation_of_documentation')->nullable();
            $table->uuid('audited_company_id_2')->nullable();
            $table->string('proven_by')->nullable();
            $table->string('company_form_number')->nullable();
            $table->date('initial_implementation_date')->nullable();
            $table->timestamps();
            $table->foreign('audit_implementation_report_module_id', 'audit_impl_report_det_fk')->references('id')->on('audit_implementation_report_modules')->cascadeOnDelete()->cascadeOnUpdate();
        });

        Schema::create('audit_glossaries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('audit_category');
            $table->string('document_name');
            $table->string('file');
            $table->text('blob_url')->nullable();
            $table->string('size')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_man_days', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->integer('minimum_people');
            $table->integer('maximum_people');
            $table->timestamps();
        });

        Schema::create('audit_risk_severities', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('audit_man_days_risk_severity', function (Blueprint $table) {
            $table->uuid('audit_man_days_id');
            $table->uuid('audit_risk_severity_id');
            $table->decimal('value', 10, 2)->nullable();
            $table->primary(['audit_man_days_id', 'audit_risk_severity_id']);
        });

        foreach (['audit_master_adjustment_factors', 'audit_master_eligibilities', 'audit_master_safety_performances', 'audit_categories'] as $master) {
            Schema::create($master, function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('name');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        Schema::create('audit_report_detail_eligibility', function (Blueprint $table) {
            $table->uuid('report_detail_id');
            $table->uuid('eligibility_id');
            $table->string('value')->nullable();
            $table->primary(['report_detail_id', 'eligibility_id']);
        });

        Schema::create('audit_report_detail_safety', function (Blueprint $table) {
            $table->uuid('report_detail_id');
            $table->uuid('safety_id');
            $table->string('value')->nullable();
            $table->primary(['report_detail_id', 'safety_id']);
        });

        Schema::create('audit_report_detail_adjustment', function (Blueprint $table) {
            $table->uuid('report_detail_id');
            $table->uuid('adjustment_id');
            $table->string('value')->nullable();
            $table->primary(['report_detail_id', 'adjustment_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_report_detail_adjustment');
        Schema::dropIfExists('audit_report_detail_safety');
        Schema::dropIfExists('audit_report_detail_eligibility');
        foreach (['audit_categories', 'audit_master_safety_performances', 'audit_master_eligibilities', 'audit_master_adjustment_factors'] as $master) {
            Schema::dropIfExists($master);
        }
        Schema::dropIfExists('audit_man_days_risk_severity');
        Schema::dropIfExists('audit_risk_severities');
        Schema::dropIfExists('audit_man_days');
        Schema::dropIfExists('audit_glossaries');
        Schema::dropIfExists('audit_implementation_report_details');
        Schema::dropIfExists('audit_implementation_report_modules');
    }
};
