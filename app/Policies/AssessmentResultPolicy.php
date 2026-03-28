// app/Policies/AssessmentResultPolicy.php
namespace App\Policies;

use App\Models\AssessmentResult;
use App\Models\User;

class AssessmentResultPolicy
{
    public function publish(User $u, AssessmentResult $r): bool
    {
        return $u->isDoanTruong();
    }

    public function confirm(User $u, AssessmentResult $r): bool
    {
        // Đoàn viên chỉ xác nhận kết quả của mình
        return $u->isDoanVien() && $r->user_id === $u->id;
    }

    public function view(User $u, AssessmentResult $r): bool
    {
        if ($r->user_id === $u->id) return true;
        if ($u->isChiDoan() && $u->branch_id === $r->branch_id) return true;
        if ($u->isLienChi() && $u->department_id === $r->department_id) return true;
        if ($u->isDoanTruong()) return true;
        return false;
    }
}
