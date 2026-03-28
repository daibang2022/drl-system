<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private function columnExists(string $table, string $column): bool
    {
        return Schema::hasColumn($table, $column);
    }

    private function indexExists(string $table, string $indexName): bool
    {
        $sql = "SELECT 1 FROM information_schema.statistics
                WHERE table_schema = DATABASE()
                  AND table_name = ?
                  AND index_name = ?
                LIMIT 1";
        return !empty(DB::select($sql, [$table, $indexName]));
    }

    public function up(): void
    {
        // 1) Thêm cột còn thiếu
        if (!$this->columnExists('branches', 'department_id')) {
            Schema::table('branches', function (Blueprint $table) {
                $table->unsignedBigInteger('department_id')->nullable()->after('id');
            });
        }
        if (!$this->columnExists('branches', 'code')) {
            Schema::table('branches', function (Blueprint $table) {
                $table->string('code', 50)->after('department_id'); // ví dụ: CNTT-K15A
            });
        }
        if (!$this->columnExists('branches', 'name')) {
            Schema::table('branches', function (Blueprint $table) {
                $table->string('name', 150)->after('code');
            });
        }
        if (!$this->columnExists('branches', 'description')) {
            Schema::table('branches', function (Blueprint $table) {
                $table->string('description', 255)->nullable()->after('name');
            });
        }
        if (!$this->columnExists('branches', 'status')) {
            Schema::table('branches', function (Blueprint $table) {
                $table->enum('status', ['active','inactive'])->default('active')->after('description');
            });
        }

        // 2) Dọn dữ liệu để có thể tạo UNIQUE(code)
        //    - Lấp code rỗng/NULL => BR_<id>
        DB::table('branches')
            ->whereNull('code')
            ->orWhere('code', '')
            ->update(['code' => DB::raw("CONCAT('BR_', id)")]);

        //    - Khử trùng lặp code (giữ id nhỏ nhất, phần còn lại thêm hậu tố _<id>)
        $dups = DB::table('branches')
            ->select('code', DB::raw('COUNT(*) as cnt'))
            ->whereNotNull('code')->where('code','<>','')
            ->groupBy('code')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('code');

        foreach ($dups as $code) {
            $rows = DB::table('branches')->where('code', $code)->orderBy('id')->get();
            $first = true;
            foreach ($rows as $row) {
                if ($first) { $first = false; continue; }
                DB::table('branches')->where('id', $row->id)
                  ->update(['code' => $row->code . '_' . $row->id]);
            }
        }

        // 3) Thêm index nếu thiếu
        if (!$this->indexExists('branches', 'branches_code_unique')) {
            DB::statement('ALTER TABLE `branches` ADD UNIQUE `branches_code_unique` (`code`)');
        }
        if (!$this->indexExists('branches', 'branches_department_id_index')) {
            DB::statement('ALTER TABLE `branches` ADD INDEX `branches_department_id_index` (`department_id`)');
        }

        // (Tuỳ chọn) Nếu muốn thêm FK tới departments (chỉ bật khi dữ liệu hợp lệ):
        // DB::statement('ALTER TABLE `branches` ADD CONSTRAINT `branches_department_fk`
        //     FOREIGN KEY (`department_id`) REFERENCES `departments`(`id`) ON DELETE SET NULL ON UPDATE CASCADE');
    }

    public function down(): void
    {
        // Gỡ index, không xoá cột để tránh mất dữ liệu
        if ($this->indexExists('branches', 'branches_code_unique')) {
            DB::statement('ALTER TABLE `branches` DROP INDEX `branches_code_unique`');
        }
        if ($this->indexExists('branches', 'branches_department_id_index')) {
            DB::statement('ALTER TABLE `branches` DROP INDEX `branches_department_id_index`');
        }

        // Nếu bạn muốn drop cột trong down, hãy kiểm tra hasColumn trước rồi drop.
    }
};
