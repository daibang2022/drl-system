<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::table('student_self_assessments', function (Blueprint $t) {
    if (!Schema::hasColumn('student_self_assessments','assessment_period_id')) {
        $t->unsignedBigInteger('assessment_period_id')->nullable(); // bỏ AFTER
        // nếu muốn vẫn sắp xếp cột: dùng ->after('id') (id chắc chắn có)
        // $t->unsignedBigInteger('assessment_period_id')->nullable()->after('id');
    }
});

  }
  public function down(): void {
    Schema::table('student_self_assessments', function (Blueprint $t) {
    if (Schema::hasColumn('student_self_assessments','assessment_period_id')) {
        $t->dropColumn('assessment_period_id');
    }
});

  }
};
