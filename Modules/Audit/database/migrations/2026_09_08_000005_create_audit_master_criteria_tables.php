<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_master_criteria', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('audit_category');
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->decimal('element_value', 8, 2)->nullable();
            $table->timestamps();
        });

        Schema::create('audit_master_sub_criteria', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('audit_master_criteria_id');
            $table->uuid('parent_id')->nullable();
            $table->text('title');
            $table->boolean('has_point')->default(false);
            $table->decimal('max_point', 10, 2)->nullable();
            $table->decimal('target_point', 10, 2)->nullable();
            $table->string('smk3_level')->nullable();
            $table->timestamps();
            $table->foreign('audit_master_criteria_id', 'audit_msub_criteria_fk')->references('id')->on('audit_master_criteria')->cascadeOnDelete()->cascadeOnUpdate();
        });

        Schema::create('audit_master_sub_criteria_points', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('audit_master_sub_criteria_id');
            $table->decimal('point', 10, 2)->nullable();
            $table->text('tooltip')->nullable();
            $table->timestamps();
            $table->foreign('audit_master_sub_criteria_id', 'audit_msub_points_fk')->references('id')->on('audit_master_sub_criteria')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_master_sub_criteria_points');
        Schema::dropIfExists('audit_master_sub_criteria');
        Schema::dropIfExists('audit_master_criteria');
    }
};
