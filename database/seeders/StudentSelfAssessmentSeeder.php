// database/seeders/StudentSelfAssessmentSeeder.php
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StudentSelfAssessmentSeeder extends Seeder
{
    public function run(): void
    {
        $uid = DB::table('users')->where('username', 'sv01')->value('id');
        $periodId = DB::table('assessment_periods')->where('name', 'HK1 2025-2026')->value('id');
        $criteriaIds = DB::table('criteria')->whereIn('code', ['C1', 'C2', 'C3', 'C4', 'C5'])->pluck('id', 'code');

        $rows = [
            ['user_id' => $uid, 'assessment_period_id' => $periodId, 'criteria_id' => $criteriaIds['C1'], 'self_score' => 8, 'note' => 'Tham gia đủ 3 buổi', 'status' => 'draft'],
            ['user_id' => $uid, 'assessment_period_id' => $periodId, 'criteria_id' => $criteriaIds['C2'], 'self_score' => 10, 'note' => null, 'status' => 'draft'],
            ['user_id' => $uid, 'assessment_period_id' => $periodId, 'criteria_id' => $criteriaIds['C3'], 'self_score' => 10, 'note' => null, 'status' => 'draft'],
            ['user_id' => $uid, 'assessment_period_id' => $periodId, 'criteria_id' => $criteriaIds['C4'], 'self_score' => 10, 'note' => null, 'status' => 'draft'],
            ['user_id' => $uid, 'assessment_period_id' => $periodId, 'criteria_id' => $criteriaIds['C5'], 'self_score' => 0, 'note' => null, 'status' => 'draft'],
        ];

        foreach ($rows as $row) {
            DB::table('student_self_assessments')->updateOrInsert(
                [
                    'user_id' => $row['user_id'],
                    'assessment_period_id' => $row['assessment_period_id'],
                    'criteria_id' => $row['criteria_id'],
                ],
                $row
            );
        }
    }
}
