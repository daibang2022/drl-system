<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\User;

class OrgSeeder extends Seeder
{
    public function run(): void
    {
        // ==== position_types ====
        $hasLevel = Schema::hasColumn('position_types', 'level');
        $hasDesc  = Schema::hasColumn('position_types', 'description');

        $base = [];
        if ($hasLevel) $base['level'] = null;
        if ($hasDesc)  $base['description'] = null;

        $rows = [
            ['id'=>1,'name'=>'Đoàn trường']    + ($hasLevel? ['level'=>1]:[]) + ($hasDesc? ['description'=>null]:[]),
            ['id'=>2,'name'=>'Liên chi đoàn']  + ($hasLevel? ['level'=>2]:[]) + ($hasDesc? ['description'=>null]:[]),
            ['id'=>3,'name'=>'Chi đoàn']       + ($hasLevel? ['level'=>3]:[]) + ($hasDesc? ['description'=>null]:[]),
            ['id'=>4,'name'=>'Đoàn viên']      + ($hasLevel? ['level'=>4]:[]) + ($hasDesc? ['description'=>null]:[]),
        ];
        DB::table('position_types')->insertOrIgnore($rows);

        // ==== departments ====
        $colsDept = Schema::getColumnListing('departments');
        $dept = [
            'id'=>1,'name'=>'Khoa CNTT','code'=>'CNTT',
            'mo_ta'=>null,'status'=>'active'
        ];
        DB::table('departments')->insertOrIgnore([
            array_intersect_key($dept, array_flip($colsDept))
        ]);

        // ==== branches ====
        $colsBranch = Schema::getColumnListing('branches');
        $branch = [
            'id'=>1,'name'=>'Chi đoàn CNTT K45','code'=>'CNTTK45','department_id'=>1,
            'description'=>null,'khoa_hoc'=>null,'mo_ta'=>null,'status'=>'active'
        ];
        DB::table('branches')->insertOrIgnore([
            array_intersect_key($branch, array_flip($colsBranch))
        ]);

        // ==== users (model User phải $table = 'user') ====
        User::updateOrCreate(['username'=>'doantruong'], [
            'password'=>'Pass@123','full_name'=>'Đoàn Trường',
            'role'=>'admin','position_type_id'=>1,'status'=>'active'
        ]);

        User::updateOrCreate(['username'=>'lienchi'], [
            'password'=>'Pass@123','full_name'=>'Liên Chi Khoa CNTT',
            'role'=>'admin','position_type_id'=>2,'department_id'=>1,'status'=>'active'
        ]);

        User::updateOrCreate(['username'=>'chidoan'], [
            'password'=>'Pass@123','full_name'=>'Bí thư Chi đoàn CNTT K45',
            'role'=>'admin','position_type_id'=>3,'department_id'=>1,'branch_id'=>1,'status'=>'active'
        ]);

        User::updateOrCreate(['username'=>'student'], [
            'password'=>'Pass@123','full_name'=>'Nguyễn Văn A',
            'role'=>'user','position_type_id'=>4,'department_id'=>1,'branch_id'=>1,'status'=>'active'
        ]);
    }
}
