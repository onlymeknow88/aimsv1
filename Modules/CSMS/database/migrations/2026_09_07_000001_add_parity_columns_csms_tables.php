<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Parity non-flow dengan newaims (tanpa ubah flow approval):
     * - biddings.revision (dipakai saat Renewal approve, newaims: string nullable)
     * - csms_checklists snapshot (newaims: sub_point, crtiteria, legal_base, note)
     * - csms_memo_ktts.date_inactive (newaims: date nullable)
     * - csms_dictionaries.reference (newaims: string nullable)
     */
    public function up(): void
    {
        Schema::table('biddings', function (Blueprint $table) {
            if (!Schema::hasColumn('biddings', 'revision')) {
                $table->string('revision')->nullable()->after('requested');
            }
        });

        Schema::table('csms_checklists', function (Blueprint $table) {
            if (!Schema::hasColumn('csms_checklists', 'sub_point')) {
                $table->string('sub_point')->nullable()->after('point');
            }
            if (!Schema::hasColumn('csms_checklists', 'crtiteria')) {
                $table->text('crtiteria')->nullable()->after('sub_point');
            }
            if (!Schema::hasColumn('csms_checklists', 'legal_base')) {
                $table->text('legal_base')->nullable()->after('crtiteria');
            }
            if (!Schema::hasColumn('csms_checklists', 'note')) {
                $table->text('note')->nullable()->after('legal_base');
            }
        });

        Schema::table('csms_memo_ktts', function (Blueprint $table) {
            if (!Schema::hasColumn('csms_memo_ktts', 'date_inactive')) {
                $table->date('date_inactive')->nullable()->after('date');
            }
        });

        Schema::table('csms_dictionaries', function (Blueprint $table) {
            if (!Schema::hasColumn('csms_dictionaries', 'reference')) {
                $table->string('reference')->nullable()->after('definition');
            }
        });
    }

    public function down(): void
    {
        Schema::table('csms_dictionaries', function (Blueprint $table) {
            if (Schema::hasColumn('csms_dictionaries', 'reference')) {
                $table->dropColumn('reference');
            }
        });

        Schema::table('csms_memo_ktts', function (Blueprint $table) {
            if (Schema::hasColumn('csms_memo_ktts', 'date_inactive')) {
                $table->dropColumn('date_inactive');
            }
        });

        Schema::table('csms_checklists', function (Blueprint $table) {
            $drop = [];
            foreach (['sub_point', 'crtiteria', 'legal_base', 'note'] as $col) {
                if (Schema::hasColumn('csms_checklists', $col)) {
                    $drop[] = $col;
                }
            }
            if (!empty($drop)) {
                $table->dropColumn($drop);
            }
        });

        Schema::table('biddings', function (Blueprint $table) {
            if (Schema::hasColumn('biddings', 'revision')) {
                $table->dropColumn('revision');
            }
        });
    }
};
