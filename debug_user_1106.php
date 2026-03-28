<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\StudentSelfAssessment;

$u1 = User::where('full_name', 'like', '%Đoàn viên 07%')->first();
$approver = User::where('username', 'abcdd')->orWhere('full_name', 'like', '%Cán bộ chi đoàn%')->first();

echo "=== Target User ===\n";
if ($u1) {
    dump($u1->only(['id', 'username', 'full_name', 'branch_id', 'position_type_id', 'department_id']));

    $ssa = StudentSelfAssessment::where('user_id', $u1->id)->orderByDesc('id')->first();
    echo "Latest Assessment:\n";
    if ($ssa) {
        dump($ssa->only(['id', 'assessment_period_id', 'status', 'user_id']));
    } else {
        echo "No assessment found.\n";
    }
} else {
    echo "User 'Đoàn viên 07' not found.\n";
}

echo "\n=== Approver ===\n";
if ($approver) {
    dump($approver->only(['id', 'username', 'full_name', 'branch_id', 'position_type_id']));
} else {
    echo "Approver not found.\n";
}
