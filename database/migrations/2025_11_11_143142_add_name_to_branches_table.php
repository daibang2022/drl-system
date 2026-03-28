<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::table('branches', function (Blueprint $t) {
      // 1) Nếu CHƯA có department_id, thêm luôn (nullable để không lỗi dữ liệu cũ)
      if (!Schema::hasColumn('branches', 'department_id')) {
        $t->unsignedBigInteger('department_id')->nullable()->after('id');
        $t->index('department_id', 'branches_department_id_index');
        // (Tuỳ ý) Nếu có bảng departments, bạn có thể thêm FK:
        // $t->foreign('department_id')->references('id')->on('departments')->nullOnDelete();
      }

      // 2) Thêm cột name (nếu chưa có)
      if (!Schema::hasColumn('branches', 'name')) {
        // Nếu đã có department_id thì đặt sau nó; nếu chưa thì thêm bình thường
        if (Schema::hasColumn('branches', 'department_id')) {
          $t->string('name', 100)->after('department_id');
        } else {
          $t->string('name', 100);
        }
      }
    });
  }

  public function down(): void {
    Schema::table('branches', function (Blueprint $t) {
      if (Schema::hasColumn('branches','name')) {
        $t->dropColumn('name');
      }
      // (Tuỳ bạn) Có thể *không* drop department_id nếu đã dùng thật sự
      // if (Schema::hasColumn('branches','department_id')) {
      //   $t->dropIndex('branches_department_id_index');
      //   $t->dropColumn('department_id');
      // }
    });
  }
};

