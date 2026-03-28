<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // 1) Đổi tên bảng 'criterias' -> 'criteria' (nếu đang tồn tại)
        if (Schema::hasTable('criterias') && !Schema::hasTable('criteria')) {
            Schema::rename('criterias', 'criteria');
        }

        // 2) Bảng 'criteria' - thêm cột còn thiếu
        if (Schema::hasTable('criteria')) {
            Schema::table('criteria', function (Blueprint $t) {
                if (!Schema::hasColumn('criteria','code')) $t->string('code',50)->unique()->after('id');
                if (!Schema::hasColumn('criteria','name')) $t->string('name',255)->after('code');
                if (!Schema::hasColumn('criteria','requires_proof')) $t->boolean('requires_proof')->default(false);
                if (!Schema::hasColumn('criteria','category')) $t->string('category',10)->nullable();
                if (!Schema::hasColumn('criteria','status')) $t->string('status',20)->default('active')->index();
                if (!Schema::hasColumn('criteria','is_automatic')) $t->boolean('is_automatic')->default(false);
                if (!Schema::hasColumn('criteria','auto_method')) $t->string('auto_method',50)->nullable();
                if (!Schema::hasColumn('criteria','auto_max_points')) $t->unsignedInteger('auto_max_points')->nullable();
                if (!Schema::hasColumn('criteria','sort_order')) $t->unsignedInteger('sort_order')->default(0);
                // timestamps nếu chưa có
                if (!Schema::hasColumn('criteria','created_at')) $t->timestamps();
            });
        } else {
            Schema::create('criteria', function (Blueprint $t) {
                $t->id();
                $t->string('code',50)->unique();
                $t->string('name',255);
                $t->boolean('requires_proof')->default(false);
                $t->string('category',10)->nullable();
                $t->string('status',20)->default('active')->index();
                $t->boolean('is_automatic')->default(false);
                $t->string('auto_method',50)->nullable();
                $t->unsignedInteger('auto_max_points')->nullable();
                $t->unsignedInteger('sort_order')->default(0);
                $t->timestamps();
            });
        }

        // 3) Bảng 'criteria_frameworks'
        if (Schema::hasTable('criteria_frameworks')) {
            Schema::table('criteria_frameworks', function (Blueprint $t) {
                if (!Schema::hasColumn('criteria_frameworks','name')) $t->string('name')->after('id');
                if (!Schema::hasColumn('criteria_frameworks','description')) $t->text('description')->nullable();
                if (!Schema::hasColumn('criteria_frameworks','total_score')) $t->unsignedInteger('total_score')->default(100);
                if (!Schema::hasColumn('criteria_frameworks','academic_year')) $t->string('academic_year',20)->nullable();
                if (!Schema::hasColumn('criteria_frameworks','semester')) $t->string('semester',10)->nullable();
                if (!Schema::hasColumn('criteria_frameworks','status')) $t->string('status',20)->default('active')->index();
                if (!Schema::hasColumn('criteria_frameworks','created_at')) $t->timestamps();
            });
        } else {
            Schema::create('criteria_frameworks', function (Blueprint $t) {
                $t->id();
                $t->string('name');
                $t->text('description')->nullable();
                $t->unsignedInteger('total_score')->default(100);
                $t->string('academic_year',20)->nullable();
                $t->string('semester',10)->nullable();
                $t->string('status',20)->default('active')->index();
                $t->timestamps();
            });
        }

        // 4) Bảng pivot 'criteria_framework_items'
        if (!Schema::hasTable('criteria_framework_items')) {
            Schema::create('criteria_framework_items', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('framework_id');
                $t->unsignedBigInteger('criteria_id');
                $t->unsignedInteger('max_points')->default(0);
                $t->unsignedInteger('sort_order')->default(0);
                $t->timestamps();
                $t->unique(['framework_id','criteria_id']);
            });
        }
    }

    public function down(): void
    {
        // rollback tối thiểu (không rename ngược để tránh mất dữ liệu)
        // Bạn có thể tùy chỉnh nếu cần.
    }
};
