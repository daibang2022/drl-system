<?php

use App\Models\User;
use App\Models\StudentSelfAssessment;

$user = User::where('student_code', 'DV202501')->first();
if (!$user) {
    echo "User DV202501 not found.\n";
    exit;
}

echo "User ID: " . $user->id . "\n";

$periodId = 21;
$statuses = StudentSelfAssessment::where('user_id', $user->id)
    ->where('assessment_period_id', $periodId)
    ->distinct()
    ->pluck('status');

echo "Distinct Statuses: " . $statuses->implode(', ') . "\n";
