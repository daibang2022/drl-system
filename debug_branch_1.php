<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;

$branchId = 1;
echo "=== Users in Branch $branchId ===\n";

$users = User::where('branch_id', $branchId)->get();
foreach ($users as $u) {
    if ($u->position_type_id == 2) { // Chi Doan
        echo "[CHI_DOAN] ID: $u->id, Name: $u->full_name, User: $u->username\n";
    }
}

// Check period 8
$p = \App\Models\AssessmentPeriod::find(8);
echo "Period 8: " . ($p ? $p->academic_year . ' - ' . $p->semester : 'Not found') . "\n";
