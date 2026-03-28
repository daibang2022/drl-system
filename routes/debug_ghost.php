<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\StudentSelfAssessment;

Route::get('/debug-ghost', function () {
    $studentCode = 'DV202501'; // Problematic User
    // Tìm user
    $user = User::where('student_code', $studentCode)->first();
    if (!$user)
        return "User $studentCode not found.";

    $periodId = request('period_id', 2); // Default period 2

    // 1. Xem tất cả record raw
    $items = DB::table('student_self_assessments')
        ->where('user_id', $user->id)
        ->where('assessment_period_id', $periodId)
        ->get();

    echo "<h1>Debug Ghost Items for $studentCode (Period $periodId)</h1>";
    echo "<p>User ID: {$user->id}</p>";
    echo "<table border='1' cellpadding='5' style='border-collapse:collapse'>";
    echo "<tr><th>ID</th><th>Crit ID</th><th>Status</th><th>Scores (Self/CD/LC/DT)</th><th>Created</th><th>Updated</th></tr>";

    foreach ($items as $item) {
        $hl = $item->status == 'submitted' ? 'background:yellow' : '';
        echo "<tr style='$hl'>";
        echo "<td>{$item->id}</td>";
        echo "<td>{$item->criteria_id}</td>";
        echo "<td>{$item->status}</td>";
        echo "<td>{$item->self_score} / {$item->chi_doan_score} / {$item->lien_chi_score} / {$item->doan_truong_score}</td>";
        echo "<td>{$item->created_at}</td>";
        echo "<td>{$item->updated_at}</td>";
        echo "</tr>";
    }
    echo "</table>";

    // 2. Kiểm tra logic Dashboard (MAX ID)
    $maxId = DB::table('student_self_assessments')
        ->where('user_id', $user->id)
        ->where('assessment_period_id', $periodId)
        ->max('id');

    echo "<h2>Max ID logic check</h2>";
    echo "Max ID detected: <b>$maxId</b><br>";
    $maxItem = $items->firstWhere('id', $maxId);
    echo "Status of Max ID: <b>" . ($maxItem ? $maxItem->status : 'NOT FOUND IN DATASET') . "</b>";

    // 3. Force Auto Fix Button
    echo "<br><br>";
    echo "<form method='POST' action='/debug-ghost/fix'>";
    echo "<input type='hidden' name='_token' value='" . csrf_token() . "'>";
    echo "<input type='hidden' name='user_id' value='{$user->id}'>";
    echo "<input type='hidden' name='period_id' value='{$periodId}'>";
    echo "<button type='submit' style='padding:10px 20px;background:red;color:white;font-weight:bold'>FORCE FIX RAW SQL</button>";
    echo "</form>";
});

Route::post('/debug-ghost/fix', function () {
    $userId = request('user_id');
    $periodId = request('period_id');

    $affected = DB::table('student_self_assessments')
        ->where('user_id', $userId)
        ->where('assessment_period_id', $periodId)
        ->update(['status' => 'reviewed']);

    echo "Force updated $affected rows to 'reviewed'. <a href='/debug-ghost'>Back to Debug</a>";
});
