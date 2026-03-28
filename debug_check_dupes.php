<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\StudentSelfAssessment;

$periodId = 8;
$users = User::whereIn('username', ['dv01', 'dv07', 'dv02', 'dv05'])->get();
// 'dv01' (Pending in img2), 'dv07' (Pending in img2), 'dv02' (Reviewed in img2), 'dv05' (Draft in img2)

foreach ($users as $u) {
    echo "=== User: {$u->username} ({$u->full_name}) ===\n";
    $items = StudentSelfAssessment::where('user_id', $u->id)
        ->where('assessment_period_id', $periodId)
        ->orderBy('id')
        ->get();

    foreach ($items as $item) {
        echo "  [ID: {$item->id}] Status: {$item->status}, Score: {$item->self_score}\n";
    }
}
