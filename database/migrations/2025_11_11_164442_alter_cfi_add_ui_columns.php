<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('criteria_framework_items', function (Blueprint $t) {
            if (!Schema::hasColumn('criteria_framework_items','unit_points')) {
                $t->unsignedInteger('unit_points')->nullable()->after('sort_order');
            }
            if (!Schema::hasColumn('criteria_framework_items','unit_limit')) {
                $t->unsignedInteger('unit_limit')->nullable()->after('unit_points');
            }
            if (!Schema::hasColumn('criteria_framework_items','right_note')) {
                $t->string('right_note',255)->nullable()->after('unit_limit');
            }

            // Nếu bảng cũ chưa có timestamps:
            if (!Schema::hasColumn('criteria_framework_items','created_at')
             && !Schema::hasColumn('criteria_framework_items','updated_at')) {
                $t->timestamps();
            }
        });
    }

    public function down(): void
    {
        // Không xoá để an toàn; nếu cần:
        // Schema::table('criteria_framework_items', function (Blueprint $t) {
        //     $t->dropColumn(['unit_points','unit_limit','right_note']);
        // });
    }
};
