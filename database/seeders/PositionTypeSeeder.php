<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PositionTypeSeeder extends Seeder
{
    public function run(): void
    {
        // 1=Đoàn trường, 2=Liên chi đoàn, 3=Cán bộ chi đoàn, 4=Đoàn viên
        $rows = [
            [
                'id' => 1,
                'code' => 'DOAN_TRUONG',
                'name' => 'Đoàn trường',
                'level' => 1,
                'description' => 'Cán bộ Đoàn trường',
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'id' => 2,
                'code' => 'LIEN_CHI',
                'name' => 'Liên chi đoàn',
                'level' => 2,
                'description' => 'Cán bộ Liên chi',
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'id' => 3,
                'code' => 'CHI_DOAN',
                'name' => 'Cán bộ chi đoàn',
                'level' => 3,
                'description' => 'Cán bộ chi đoàn',
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'id' => 4,
                'code' => 'DOAN_VIEN',
                'name' => 'Đoàn viên',
                'level' => 4,
                'description' => 'Đoàn viên',
                'created_at' => now(), 'updated_at' => now(),
            ],
        ];

        // upsert theo id để chạy nhiều lần không lỗi
        DB::table('position_types')->upsert(
            $rows,
            ['id'],
            ['code','name','level','description','updated_at']
        );
    }
}
