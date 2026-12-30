<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// FIX-012 UAT: lokasi susunan kegiatan bisa multi (pivot), kolom string
// `location` lama dipertahankan untuk kompatibilitas tampilan.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_schedule_locations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('schedule_id');
            $table->uuid('audit_location_id');
            $table->timestamps();
            $table->unique(['schedule_id', 'audit_location_id'], 'schedule_locations_unique');
            $table->foreign('schedule_id', 'schedule_locations_sched_fk')
                ->references('id')->on('audit_implementation_activity_detail_schedules')
                ->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('audit_location_id', 'schedule_locations_loc_fk')
                ->references('id')->on('audit_locations')
                ->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_schedule_locations');
    }
};
