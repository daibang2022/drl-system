<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('student_self_assessments')) return;

        // Nếu CHƯA có cột user_id: thêm tạm NULL, backfill rồi đổi NOT NULL + index
        if (! Schema::hasColumn('student_self_assessments','user_id')) {
            Schema::table('student_self_assessments', function (Blueprint $t) {
                $t->unsignedBigInteger('user_id')->nullable()->after('id');
            });

            // backfill từ student_id (nếu có)
            if (Schema::hasColumn('student_self_assessments','student_id')) {
                DB::statement('UPDATE student_self_assessments SET user_id = student_id WHERE user_id IS NULL');
            }

            // đổi NOT NULL (không dùng doctrine/dbal)
            DB::statement('ALTER TABLE student_self_assessments MODIFY user_id BIGINT UNSIGNED NOT NULL');

            // tạo index cho user_id
            Schema::table('student_self_assessments', function (Blueprint $t) {
                $t->index('user_id');
            });
        } else {
            // ĐÃ có cột user_id: chỉ backfill nếu còn NULL
            if (Schema::hasColumn('student_self_assessments','student_id')) {
                DB::statement('UPDATE student_self_assessments SET user_id = student_id WHERE user_id IS NULL');
            }
            // (tuỳ chọn) đảm bảo NOT NULL
            try {
                DB::statement('ALTER TABLE student_self_assessments MODIFY user_id BIGINT UNSIGNED NOT NULL');
            } catch (\Throwable $e) {
                // bỏ qua nếu đã đúng kiểu/constraint
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('student_self_assessments','user_id')) {
            Schema::table('student_self_assessments', function (Blueprint $t) {
                // dropIndex với mảng sẽ tự suy tên index
                try { $t->dropIndex(['user_id']); } catch (\Throwable $e) {}
                $t->dropColumn('user_id');
            });
        }
    }
};
