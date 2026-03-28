<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::table('assessment_periods', function (Blueprint $t) {
      if (!Schema::hasColumn('assessment_periods','created_by')) {
        $t->unsignedBigInteger('created_by')->nullable();
        // Tránh thêm FK nếu bảng user của bạn không chuẩn 'users'.
        // Nếu muốn FK và bảng là 'user':
        // $t->foreign('created_by')->references('id')->on('user')->nullOnDelete();
      }
    });
  }

  public function down(): void {
    Schema::table('assessment_periods', function (Blueprint $t) {
      if (Schema::hasColumn('assessment_periods','created_by')) {
        // Nếu đã thêm FK thì dropForeign trước:
        // $t->dropForeign(['created_by']);
        $t->dropColumn('created_by');
      }
    });
  }
};
