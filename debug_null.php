<?php

use Illuminate\Support\Facades\DB;
use App\Models\StudentSelfAssessment;

// 1. Check Schema
echo "--- SCHEMA ---\n";
$cols = DB::select('DESCRIBE student_self_assessments chi_doan_score');
print_r($cols);

// 2. Check Data
echo "\n--- DATA (User 62) ---\n";
$items = StudentSelfAssessment::where('user_id', 62)
    ->where('assessment_period_id', 21)
    ->select('id', 'chi_doan_score', 'status')
    ->get();

foreach ($items as $item) {
    echo "ID: {$item->id} | Status: {$item->status} | Score: [";
    var_dump($item->chi_doan_score);
    echo "]\n";
}
