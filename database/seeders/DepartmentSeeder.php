<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        // dữ liệu chuẩn (có cả mo_ta để tương thích tài liệu),
        // nhưng sẽ được lọc theo cột thật sự có trong DB
        $rows = [
            ['id'=>1,'name'=>'CNTT','code'=>'FIT','mo_ta'=>null,'description'=>null,'status'=>'active'],
            ['id'=>2,'name'=>'Kinh tế','code'=>'FBE','mo_ta'=>null,'description'=>null,'status'=>'active'],
        ];

        // danh sách cột thực tế của bảng
        $cols = Schema::getColumnListing('departments');
        $colSet = array_flip($cols);

        foreach ($rows as $r) {
            // nếu không có cột mo_ta nhưng có description => map mo_ta -> description
            if (!in_array('mo_ta', $cols) && in_array('description', $cols) && isset($r['mo_ta']) && !isset($r['description'])) {
                $r['description'] = $r['mo_ta'];
            }
            // loại bỏ key không tồn tại trong bảng
            $r = array_intersect_key($r, $colSet);

            // bắt buộc phải có id, name
            if (!isset($r['id']) || !isset($r['name'])) continue;

            DB::table('departments')->updateOrInsert(['id' => $r['id']], $r);
        }
    }
}
