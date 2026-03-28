<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DepartmentPeriodActivationSeeder extends Seeder
{
    public function run(): void
    {
        $periodId = DB::table('assessment_periods')->where('name', 'HK1 2025-2026')->value('id');
        $deptId = DB::table('departments')->where('name', 'CNTT')->value('id'); // Khoa CNTT

        DB::table('department_period_activation')->updateOrInsert(
            ['assessment_period_id' => $periodId, 'department_id' => $deptId],
            [
                'activated_by'    => 1, // Admin user ID
                'activated_at'    => now(),
                'local_start_date' => now()->subDays(7)->toDateString(),
                'local_end_date'   => now()->addDays(30)->toDateString(),
            ]
        );
    }
}
