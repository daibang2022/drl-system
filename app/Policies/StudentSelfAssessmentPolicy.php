// app/Policies/StudentSelfAssessmentPolicy.php
namespace App\Policies;

use App\Models\StudentSelfAssessment;
use App\Models\User;
use App\Models\PositionType;

class StudentSelfAssessmentPolicy
{
    public function view(User $u, StudentSelfAssessment $a): bool
    {
        // Owner hoặc cùng chi đoàn/khoa (tuỳ cấp)
        if ($a->user_id === $u->id) return true;
        if ($u->isChiDoan() && $u->branch_id === $a->user->branch_id) return true;
        if ($u->isLienChi() && $u->department_id === $a->user->department_id) return true;
        if ($u->isDoanTruong()) return true;
        return false;
    }

    public function update(User $u, StudentSelfAssessment $a): bool
    {
        // Đoàn viên chỉnh khi còn draft/submitted của chính mình
        if ($u->id === $a->user_id && in_array($a->status, ['draft','submitted'], true)) return true;
        return false;
    }

    public function review(User $u, StudentSelfAssessment $a): bool
    {
        // Chi đoàn review trong chi đoàn
        return $u->isChiDoan() && $u->branch_id === $a->user->branch_id;
    }

    public function approve(User $u, StudentSelfAssessment $a): bool
    {
        // Liên chi duyệt trong khoa
        return $u->isLienChi() && $u->department_id === $a->user->department_id;
    }

    public function finalize(User $u, StudentSelfAssessment $a): bool
    {
        // Đoàn trường duyệt cuối
        return $u->isDoanTruong();
    }
}
