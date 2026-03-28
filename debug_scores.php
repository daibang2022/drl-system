<?php

echo "=== CHECKING STUDENT DV202505 SCORES ===\n";

$student = App\Models\User::where('student_code', 'DV202505')->first();

if (!$student) {
    echo "Student not found\n";
    exit;
}

echo "Student ID: {$student->id}\n";
echo "Name: {$student->full_name}\n\n";

echo "=== StudentSelfAssessment (chi_doan_score) ===\n";
$assessments = App\Models\StudentSelfAssessment::where('user_id', $student->id)
    ->where('assessment_period_id', 1)
    ->orderBy('criteria_id')
    ->get();

foreach ($assessments as $a) {
    $score = $a->chi_doan_score !== null ? $a->chi_doan_score : 'NULL';
    echo "CT{$a->criteria_id}: {$score} (status: {$a->status})\n";
    if ($a->review_note) {
        echo "  Note: {$a->review_note}\n";
    }
}

echo "\n=== LAST MEETING ===\n";
$meeting = App\Models\ReviewMeeting::orderBy('id', 'desc')->first();

if ($meeting) {
    echo "Meeting ID: {$meeting->id}\n";
    echo "Status: {$meeting->status}\n";
    echo "Criteria in meeting: ";
    $criteriaIds = $meeting->criteria->pluck('criteria_id')->toArray();
    echo implode(', ', $criteriaIds) . "\n";

    echo "\n=== Scores in meeting ===\n";
    $scores = App\Models\ReviewMeetingScore::where('meeting_id', $meeting->id)
        ->where('target_id', $student->id)
        ->get();

    foreach ($scores as $score) {
        echo "CT{$score->criterion_id}: {$score->score} (by user {$score->scorer_id})\n";
    }
}
