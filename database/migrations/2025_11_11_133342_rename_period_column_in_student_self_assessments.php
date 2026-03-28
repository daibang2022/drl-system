<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('student_self_assessments', function (Blueprint $t) {
            if (Schema::hasColumn('student_self_assessments', 'period_id') &&
                !Schema::hasColumn('student_self_assessments', 'assessment_period_id')) {
                $t->renameColumn('period_id', 'assessment_period_id');
            }
            if (Schema::hasColumn('student_self_assessments', 'ap_id') &&
                !Schema::hasColumn('student_self_assessments', 'assessment_period_id')) {
                $t->renameColumn('ap_id', 'assessment_period_id');
            }
        });
    }
    public function down(): void {
        // tuỳ bạn muốn đổi ngược lại tên nào
    }
};
