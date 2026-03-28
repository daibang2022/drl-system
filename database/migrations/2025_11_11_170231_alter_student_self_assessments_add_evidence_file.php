<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('student_self_assessments')) {
            return;
        }

        Schema::table('student_self_assessments', function (Blueprint $t) {
            if (! Schema::hasColumn('student_self_assessments', 'evidence_file')) {
                // Tạo cột
                $col = $t->string('evidence_file', 255)->nullable();

                // Chỉ đặt AFTER nếu cột tham chiếu thực sự tồn tại
                if (Schema::hasColumn('student_self_assessments', 'doan_truong_score')) {
                    $col->after('doan_truong_score');
                } elseif (Schema::hasColumn('student_self_assessments', 'chi_doan_score')) {
                    $col->after('chi_doan_score');
                } elseif (Schema::hasColumn('student_self_assessments', 'self_score')) {
                    $col->after('self_score');
                }
                // Nếu không có cột nào ở trên thì để ở cuối bảng (không AFTER)
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('student_self_assessments', 'evidence_file')) {
            Schema::table('student_self_assessments', function (Blueprint $t) {
                $t->dropColumn('evidence_file');
            });
        }
    }
};
