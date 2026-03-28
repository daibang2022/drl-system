<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\StudentSelfAssessment;
use App\Models\User;
use App\Models\PositionType;

$periodId = 8;
$branchId = 1;

echo "DOAN_VIEN const: " . PositionType::DOAN_VIEN . "\n";

$ssaTable = (new StudentSelfAssessment)->getTable();
$userTable = (new User)->getTable();

$latestSub = StudentSelfAssessment::query()
    ->selectRaw('MAX(id) as id')
    ->where('assessment_period_id', $periodId)
    ->groupBy('user_id');

$base = StudentSelfAssessment::query()
    ->from("$ssaTable as s")
    ->joinSub($latestSub, 'latest', function ($join) {
        $join->on('latest.id', '=', 's.id');
    })
    ->join("$userTable as u", 'u.id', '=', 's.user_id')
    ->where('s.assessment_period_id', $periodId)
    ->where('u.branch_id', $branchId)
    ->where('u.position_type_id', PositionType::DOAN_VIEN)
    ->select('s.id', 's.user_id', 's.status', 'u.student_code', 'u.full_name');

$count = (clone $base)->count();
echo "Base Query Count: $count\n";

$pending = (clone $base)->where('s.status', 'submitted')->get();
echo "Pending List (" . $pending->count() . "):\n";
foreach ($pending as $p) {
    echo "- ID: {$p->id}, UserID: {$p->user_id}, Name: {$p->full_name}, Status: {$p->status}\n";
}
