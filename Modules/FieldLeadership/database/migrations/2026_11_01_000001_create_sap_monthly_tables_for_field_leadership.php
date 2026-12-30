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
        if (!Schema::hasTable('sap_monthly_actual')) {
            Schema::create('sap_monthly_actual', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('user_id')->nullable()->index();
                $table->uuid('employee_id')->nullable()->index();
                $table->string('module_name')->nullable()->default('Field Leadership');
                $table->string('module_slug')->default('field-leadership')->index();
                $table->string('employee_number')->nullable();
                $table->string('employee_name')->nullable();
                $table->integer('year')->index();
                $table->unsignedInteger('january')->default(0);
                $table->unsignedInteger('february')->default(0);
                $table->unsignedInteger('march')->default(0);
                $table->unsignedInteger('april')->default(0);
                $table->unsignedInteger('may')->default(0);
                $table->unsignedInteger('june')->default(0);
                $table->unsignedInteger('july')->default(0);
                $table->unsignedInteger('august')->default(0);
                $table->unsignedInteger('september')->default(0);
                $table->unsignedInteger('october')->default(0);
                $table->unsignedInteger('november')->default(0);
                $table->unsignedInteger('december')->default(0);
                $table->unsignedInteger('total')->default(0);
                $table->timestamps();
                $table->softDeletes();

                $table->index(['employee_id', 'year', 'module_slug'], 'sap_actual_emp_year_mod_idx');
            });
        }

        if (!Schema::hasTable('sap_monthly_target')) {
            Schema::create('sap_monthly_target', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('user_id')->nullable()->index();
                $table->uuid('employee_id')->nullable()->index();
                $table->string('module_name')->nullable()->default('Field Leadership');
                $table->string('module_slug')->default('field-leadership')->index();
                $table->integer('year')->index();
                $table->unsignedInteger('january')->default(0);
                $table->unsignedInteger('february')->default(0);
                $table->unsignedInteger('march')->default(0);
                $table->unsignedInteger('april')->default(0);
                $table->unsignedInteger('may')->default(0);
                $table->unsignedInteger('june')->default(0);
                $table->unsignedInteger('july')->default(0);
                $table->unsignedInteger('august')->default(0);
                $table->unsignedInteger('september')->default(0);
                $table->unsignedInteger('october')->default(0);
                $table->unsignedInteger('november')->default(0);
                $table->unsignedInteger('december')->default(0);
                $table->unsignedInteger('total')->default(0);
                $table->timestamps();
                $table->softDeletes();

                $table->index(['employee_id', 'year', 'module_slug'], 'sap_target_emp_year_mod_idx');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sap_monthly_target');
        Schema::dropIfExists('sap_monthly_actual');
    }
};
