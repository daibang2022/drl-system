<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::table('assessment_periods', function (Blueprint $t) {
      if (Schema::hasColumn('assessment_periods','semester')) {
        $t->string('semester', 20)->nullable()->change();       // 'HK1' / 'HK2'
      }
      if (Schema::hasColumn('assessment_periods','academic_year')) {
        $t->string('academic_year', 20)->nullable()->change();  // '2024-2025'
      }
      // (tuỳ) nếu 'status' đang là int, bạn có thể đổi về string:
      // if (Schema::hasColumn('assessment_periods','status')) {
      //   $t->string('status', 20)->default('draft')->change();
      // }
    });
  }
  public function down(): void {
    // Không cần đổi lại kiểu cũ (tuỳ bạn có muốn viết ngược lại hay không)
  }
};
