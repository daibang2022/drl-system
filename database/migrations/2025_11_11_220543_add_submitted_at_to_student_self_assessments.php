<?php

// database/migrations/xxxx_xx_xx_xxxxxx_add_submitted_at_to_student_self_assessments.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::table('student_self_assessments', function (Blueprint $t) {
      if (!Schema::hasColumn('student_self_assessments','submitted_at')) {
        $t->timestamp('submitted_at')->nullable()->after('self_score');
      }
    });
  }
  public function down(): void {
    Schema::table('student_self_assessments', function (Blueprint $t) {
      $t->dropColumn('submitted_at');
    });
  }
};
