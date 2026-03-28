<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
  public function up(): void {
    // Nếu có FK tới bảng frameworks, nên drop trước khi change
    try {
        Schema::table('assessment_periods', function (Blueprint $t) {
            // Thử drop FK nếu có (tên phổ biến, nếu khác thì bỏ qua)
            $t->dropForeign(['framework_id']);
        });
    } catch (\Throwable $e) { /* bỏ qua nếu không có FK */ }

    Schema::table('assessment_periods', function (Blueprint $t) {
        if (Schema::hasColumn('assessment_periods','framework_id')) {
            $t->unsignedBigInteger('framework_id')->nullable()->change();
        } else {
            // Nếu cột chưa tồn tại, thêm mới dạng nullable cho chắc
            $t->unsignedBigInteger('framework_id')->nullable();
        }
    });
  }

  public function down(): void {
    // Tuỳ bạn có muốn đổi lại NOT NULL hay không
    // Ví dụ: để nguyên, không đổi lại
  }
};
