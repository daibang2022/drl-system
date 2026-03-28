<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Nếu bảng chưa tồn tại, tạo mới đúng chuẩn
        if (! Schema::hasTable('position_types')) {
            Schema::create('position_types', function (Blueprint $t) {
                $t->id();
                $t->string('name', 50)->unique();       // tên loại chức vụ
                $t->integer('level');                   // 1=Đoàn trường, 2=Liên chi, 3=Chi đoàn, 4=Đoàn viên
                $t->text('description')->nullable();    // mô tả
                $t->timestamps();
            });
            return;
        }

        // Nếu bảng đã có, thêm cột còn thiếu từng bước, tránh 'after' trỏ cột không tồn tại
        // 1) Thêm 'name' nếu thiếu
        if (! Schema::hasColumn('position_types', 'name')) {
            Schema::table('position_types', function (Blueprint $t) {
                // đặt sau id cho an toàn
                $t->string('name', 50)->unique()->after('id');
            });
        }

        // 2) Thêm 'level' nếu thiếu (đặt sau 'name' nếu có, nếu không thì sau 'id')
        if (! Schema::hasColumn('position_types', 'level')) {
            $after = Schema::hasColumn('position_types', 'name') ? 'name' : 'id';
            Schema::table('position_types', function (Blueprint $t) use ($after) {
                $t->integer('level')->after($after);
            });
        }

        // 3) Thêm 'description' nếu thiếu
        if (! Schema::hasColumn('position_types', 'description')) {
            Schema::table('position_types', function (Blueprint $t) {
                $t->text('description')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Chỉ rollback phần thêm cột (không xoá bảng nếu đã có từ trước)
        if (Schema::hasTable('position_types')) {
            Schema::table('position_types', function (Blueprint $t) {
                if (Schema::hasColumn('position_types', 'description')) $t->dropColumn('description');
                if (Schema::hasColumn('position_types', 'level')) $t->dropColumn('level');
                // KHÔNG drop 'name' vì có thể đã tồn tại từ trước hoặc đang dùng
            });
        }
    }
};
