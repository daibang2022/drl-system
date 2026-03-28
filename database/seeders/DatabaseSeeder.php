<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            DemoDoanVienSeeder::class,
            PositionTypeSeeder::class,
            DepartmentSeeder::class,
            BranchSeeder::class,
            UserSeeder::class,
            CriteriaSeeder::class,
            CriteriaFrameworkSeeder::class,
            AssessmentPeriodSeeder::class,
            DepartmentActivationSeeder::class,
            ConductScoreSeeder::class,
            StudentSelfAssessmentSeeder::class,
        ]);
    }
}
