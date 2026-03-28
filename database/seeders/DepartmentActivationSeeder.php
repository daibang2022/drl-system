<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DepartmentActivationSeeder extends Seeder
{
    public function run(): void
    {
        $periodId = DB::table('assessment_periods')->where('name','HK1 2025-2026')->value('id');

        DB::table('department_period_activation')->updateOrInsert(
            ['assessment_period_id'=>$periodId, 'department_id'=>1],
            [
                'activated_by'=>DB::table('user')->where('username','lc_cntt')->value('id'),
                'activated_at'=>now(),
                'local_start_date'=>now()->subDays(3),
                'local_end_date'=>now()->addDays(25),
            ]
        );
    }
}
