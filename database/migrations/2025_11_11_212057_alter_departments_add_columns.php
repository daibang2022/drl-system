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
        // 1) Bổ sung cột nếu thiếu
        if (!$this->columnExists('departments', 'code')) {
            Schema::table('departments', function (Blueprint $table) {
                $table->string('code', 20)->after('id');
            });
        }
        if (!$this->columnExists('departments', 'name')) {
            Schema::table('departments', function (Blueprint $table) {
                $table->string('name', 150)->after('code');
            });
        }
        if (!$this->columnExists('departments', 'description')) {
            Schema::table('departments', function (Blueprint $table) {
                $table->string('description', 255)->nullable()->after('name');
            });
        }
        if (!$this->columnExists('departments', 'status')) {
            Schema::table('departments', function (Blueprint $table) {
                $table->enum('status', ['active','inactive'])->default('active')->after('description');
            });
        }

        // 2) Dọn dữ liệu để tạo UNIQUE(code) không bị lỗi
        //    - Điền code rỗng/NULL => DEP_<id>
        DB::table('departments')
            ->whereNull('code')
            ->orWhere('code', '')
            ->update(['code' => DB::raw("CONCAT('DEP_', id)")]);

        //    - Khử trùng lặp code: giữ bản có id nhỏ nhất, bản còn lại thêm hậu tố _<id>
        $dups = DB::table('departments')
            ->select('code', DB::raw('COUNT(*) as cnt'))
            ->whereNotNull('code')->where('code','<>','')
            ->groupBy('code')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('code');

        foreach ($dups as $code) {
            $rows = DB::table('departments')->where('code', $code)->orderBy('id')->get();
            $first = true;
            foreach ($rows as $row) {
                if ($first) { $first = false; continue; }
                DB::table('departments')->where('id', $row->id)
                  ->update(['code' => $row->code . '_' . $row->id]);
            }
        }

        // 3) Thêm index nếu thiếu
        if (!$this->indexExists('departments', 'departments_code_unique')) {
            DB::statement('ALTER TABLE `departments` ADD UNIQUE `departments_code_unique` (`code`)');
        }
        if (!$this->indexExists('departments', 'departments_name_index')) {
            DB::statement('ALTER TABLE `departments` ADD INDEX `departments_name_index` (`name`)');
        }
    }

    public function down(): void
    {
        // Chỉ gỡ index, không drop cột để tránh mất dữ liệu
        if ($this->indexExists('departments', 'departments_code_unique')) {
            DB::statement('ALTER TABLE `departments` DROP INDEX `departments_code_unique`');
        }
        if ($this->indexExists('departments', 'departments_name_index')) {
            DB::statement('ALTER TABLE `departments` DROP INDEX `departments_name_index`');
        }
    }
};
