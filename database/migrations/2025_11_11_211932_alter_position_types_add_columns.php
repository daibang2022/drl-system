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
        // 1) Bổ sung cột còn thiếu (idempotent)
        if (!$this->columnExists('position_types', 'name')) {
            Schema::table('position_types', function (Blueprint $table) {
                $table->string('name', 100)->after('id');
            });
        }
        if (!$this->columnExists('position_types', 'level')) {
            Schema::table('position_types', function (Blueprint $table) {
                $table->tinyInteger('level')->unsigned()->after('name');
            });
        }
        if (!$this->columnExists('position_types', 'code')) {
            Schema::table('position_types', function (Blueprint $table) {
                $table->string('code', 32)->after('level');
            });
        }
        if (!$this->columnExists('position_types', 'description')) {
            Schema::table('position_types', function (Blueprint $table) {
                $table->string('description', 255)->nullable()->after('code');
            });
        }

        // 2) Dọn dữ liệu trước khi thêm UNIQUE(code)
        //    - Điền code rỗng/NULL => PT_<id>
        DB::table('position_types')
            ->whereNull('code')
            ->orWhere('code', '')
            ->update(['code' => DB::raw("CONCAT('PT_', id)")]);

        //    - Khử trùng lặp code: giữ bản có id nhỏ nhất, các bản còn lại thêm hậu tố _<id>
        $dups = DB::table('position_types')
            ->select('code', DB::raw('COUNT(*) as cnt'))
            ->whereNotNull('code')->where('code', '<>', '')
            ->groupBy('code')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('code');

        foreach ($dups as $code) {
            $rows = DB::table('position_types')->where('code', $code)->orderBy('id')->get();
            $first = true;
            foreach ($rows as $row) {
                if ($first) { $first = false; continue; }
                DB::table('position_types')->where('id', $row->id)
                  ->update(['code' => $row->code . '_' . $row->id]);
            }
        }

        // (Tuỳ chọn) Nếu muốn UNIQUE(level), dọn duplicate level tương tự hoặc để NULL cho bản thừa:
        // $lvlDups = DB::table('position_types')->select('level', DB::raw('COUNT(*) as cnt'))
        //     ->whereNotNull('level')->groupBy('level')->havingRaw('COUNT(*) > 1')->pluck('level');
        // foreach ($lvlDups as $lvl) {
        //     $rows = DB::table('position_types')->where('level',$lvl)->orderBy('id')->get();
        //     $first = true;
        //     foreach ($rows as $row) {
        //         if ($first) { $first=false; continue; }
        //         DB::table('position_types')->where('id',$row->id)->update(['level'=>null]);
        //     }
        // }

        // 3) Thêm unique indexes nếu còn thiếu
        if (!$this->indexExists('position_types', 'position_types_code_unique')) {
            DB::statement('ALTER TABLE `position_types` ADD UNIQUE `position_types_code_unique` (`code`)');
        }
        // Nếu muốn enforce unique(level) thì bật dòng dưới (sau khi chắc hết trùng level)
        // if (!$this->indexExists('position_types', 'position_types_level_unique')) {
        //     DB::statement('ALTER TABLE `position_types` ADD UNIQUE `position_types_level_unique` (`level`)');
        // }
    }

    public function down(): void
    {
        if ($this->indexExists('position_types', 'position_types_code_unique')) {
            DB::statement('ALTER TABLE `position_types` DROP INDEX `position_types_code_unique`');
        }
        if ($this->indexExists('position_types', 'position_types_level_unique')) {
            DB::statement('ALTER TABLE `position_types` DROP INDEX `position_types_level_unique`');
        }

        // Không drop cột trong down để tránh mất dữ liệu, chỉ drop index.
        // Nếu bạn muốn drop cột, hãy thêm kiểm tra hasColumn trước khi drop.
    }
};
