<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('student_self_assessments')) return;

        Schema::table('student_self_assessments', function (Blueprint $t) {
            if (!Schema::hasColumn('student_self_assessments','user_id')) {
                $t->unsignedBigInteger('user_id')->nullable()->after('id');
                $t->index('user_id');
            }
        });

        // Nếu có cột student_id thì copy dữ liệu sang user_id
        if (Schema::hasColumn('student_self_assessments','student_id')) {
            DB::statement('UPDATE student_self_assessments SET user_id = student_id WHERE user_id IS NULL');
        }

        // Nếu bạn muốn đặt NOT NULL sau khi backfill xong:
        // DB::statement('ALTER TABLE student_self_assessments MODIFY user_id BIGINT UNSIGNED NOT NULL');
    }

    public function down(): void
    {
        if (Schema::hasColumn('student_self_assessments','user_id')) {
            Schema::table('student_self_assessments', function (Blueprint $t) {
                $t->dropIndex(['user_id']);
                $t->dropColumn('user_id');
            });
        }
    }
};
