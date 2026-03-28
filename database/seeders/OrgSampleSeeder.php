<?php

// database/seeders/OrgSampleSeeder.php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Department;
use App\Models\Branch;

class OrgSampleSeeder extends Seeder
{
    public function run(): void
    {
        $cntt = Department::firstOrCreate(['code'=>'CNTT'], ['name'=>'Khoa CNTT']);
        $kt   = Department::firstOrCreate(['code'=>'KT'],   ['name'=>'Khoa Kinh tế']);

        Branch::firstOrCreate(['code'=>'CNTT-K15A'], ['name'=>'Chi đoàn CNTT K15A','department_id'=>$cntt->id]);
        Branch::firstOrCreate(['code'=>'CNTT-K15B'], ['name'=>'Chi đoàn CNTT K15B','department_id'=>$cntt->id]);
        Branch::firstOrCreate(['code'=>'KT-K14A'],   ['name'=>'Chi đoàn Kinh tế K14A','department_id'=>$kt->id]);
    }
}

