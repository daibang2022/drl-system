<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BranchSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['id'=>1,'name'=>'CNTT-K23-01','code'=>'D23 CNTT1','department_id'=>1,'description'=>null,'mo_ta'=>null,'khoa_hoc'=>'K23','status'=>'active'],
            ['id'=>2,'name'=>'CNTT-K23-02','code'=>'D23 CNTT2','department_id'=>1,'description'=>null,'mo_ta'=>null,'khoa_hoc'=>'K23','status'=>'active'],
        ];

        $cols = Schema::getColumnListing('branches');
        $colSet = array_flip($cols);

        foreach ($rows as $r) {
            // map mo_ta -> description nếu cần
            if (!in_array('mo_ta', $cols) && in_array('description', $cols) && isset($r['mo_ta']) && !isset($r['description'])) {
                $r['description'] = $r['mo_ta'];
            }
            // nếu không có cột khoa_hoc thì loại bỏ
            if (!in_array('khoa_hoc', $cols)) unset($r['khoa_hoc']);

            $r = array_intersect_key($r, $colSet);

            if (!isset($r['id']) || !isset($r['name'])) continue;

            DB::table('branches')->updateOrInsert(['id' => $r['id']], $r);
        }
    }
}
