<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\StudentSelfAssessment;

// Direct lookups
$u1 = User::find(67); // dv07
$approver = User::where('username', 'abcdd')->first();

echo "=== DV07 (ID: 67) ===\n";
if ($u1) {
    echo "Branch ID: " . $u1->branch_id . "\n";
    echo "Position: " . $u1->position_type_id . "\n";

    $ssa = StudentSelfAssessment::where('user_id', $u1->id)->orderByDesc('id')->first();
    if ($ssa) {
        echo "Assessment Period: " . $ssa->assessment_period_id . "\n";
        echo "Assessment Status: " . $ssa->status . "\n";
    } else {
        echo "No assessment found.\n";
    }
}

echo "\n=== Approver (abcdd) ===\n";
if ($approver) {
    echo "ID: " . $approver->id . "\n";
    echo "Branch ID: " . $approver->branch_id . "\n";
    echo "Position: " . $approver->position_type_id . "\n";
} else {
    echo "User 'abcdd' not found.\n";
}
