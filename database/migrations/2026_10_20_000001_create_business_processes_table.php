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
        if (!Schema::hasTable('business_processes')) {
            Schema::create('business_processes', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('head_id')->nullable();
                $table->string('code')->nullable();
                $table->string('document_code')->unique()->nullable();
                $table->string('name');
                $table->timestamps();
                $table->softDeletes();
            });
        }

        // Copy all existing records from departments to business_processes
        if (Schema::hasTable('departments')) {
            $departments = DB::table('departments')->get();
            foreach ($departments as $dept) {
                DB::table('business_processes')->updateOrInsert(
                    ['id' => $dept->id],
                    [
                        'head_id'       => $dept->head_id,
                        'code'          => $dept->code,
                        'document_code' => $dept->document_code,
                        'name'          => $dept->name,
                        'created_at'    => $dept->created_at,
                        'updated_at'    => $dept->updated_at,
                        'deleted_at'    => $dept->deleted_at ?? null,
                    ]
                );
            }

            // Empty the departments table as requested
            Schema::disableForeignKeyConstraints();
            DB::table('departments')->truncate();
            Schema::enableForeignKeyConstraints();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('business_processes') && Schema::hasTable('departments')) {
            $bps = DB::table('business_processes')->get();
            foreach ($bps as $bp) {
                DB::table('departments')->updateOrInsert(
                    ['id' => $bp->id],
                    [
                        'head_id'       => $bp->head_id,
                        'code'          => $bp->code,
                        'document_code' => $bp->document_code,
                        'name'          => $bp->name,
                        'created_at'    => $bp->created_at,
                        'updated_at'    => $bp->updated_at,
                        'deleted_at'    => $bp->deleted_at ?? null,
                    ]
                );
            }
        }

        Schema::dropIfExists('business_processes');
    }
};
