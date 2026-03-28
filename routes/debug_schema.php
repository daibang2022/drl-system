<?php
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Route;

Route::get('/debug-schema-2', function () {
    $table = 'student_self_assessments';

    // 1. Check Columns existence
    $cols = ['criteria_id', 'self_score', 'evidence_file', 'quantity', 'note'];
    $existence = [];
    foreach ($cols as $c) {
        $existence[$c] = Schema::hasColumn($table, $c);
    }

    // 2. Check Type of self_score
    try {
        $type = Schema::getColumnType($table, 'self_score');
    } catch (\Throwable $e) {
        $type = 'error: ' . $e->getMessage();
    }

    // 3. Duplicates
    $duplicates = \Illuminate\Support\Facades\DB::table($table)
        ->select('user_id', 'assessment_period_id', 'criteria_id', \Illuminate\Support\Facades\DB::raw('COUNT(*) as c'))
        ->groupBy('user_id', 'assessment_period_id', 'criteria_id')
        ->having('c', '>', 1)
        ->limit(10)
        ->get();

    return response()->json([
        'existence' => $existence,
        'self_score_type' => $type,
        'duplicates' => $duplicates
    ]);
});
