<?php

namespace App\Policies;

use App\Models\User;
use App\Models\PositionType;
use Illuminate\Auth\Access\HandlesAuthorization;

class UserPolicy
{
    use HandlesAuthorization;

    /**
     * Quyền xem danh sách tài khoản (/users)
     */
    public function viewAny(User $auth): bool
    {
        // Đoàn trường, Liên chi, Cán bộ chi đoàn được xem danh sách
        return in_array(
            (int) $auth->position_type_id,
            [PositionType::DOAN_TRUONG, PositionType::LIEN_CHI, PositionType::CHI_DOAN],
            true
        );
    }

    /**
     * Xem 1 tài khoản cụ thể
     */
    public function view(User $auth, User $target): bool
    {
        // Ai cũng xem được chính mình
        if ($auth->id === $target->id) {
            return true;
        }

        // Đoàn trường xem tất cả
        if ((int) $auth->position_type_id === PositionType::DOAN_TRUONG) {
            return true;
        }

        // Liên chi: chỉ xem trong khoa mình
        if ((int) $auth->position_type_id === PositionType::LIEN_CHI) {
            return $auth->department_id
                && $auth->department_id === $target->department_id;
        }

        // Cán bộ chi đoàn: chỉ xem chi đoàn mình
        if ((int) $auth->position_type_id === PositionType::CHI_DOAN) {
            return $auth->branch_id
                && $auth->branch_id === $target->branch_id;
        }

        // Đoàn viên thường: chỉ xem được chính mình (ở trên đã xử lý)
        return false;
    }

    /**
     * Được phép gán/chỉnh sửa cấp bậc cho user khác hay không
     * (nếu bạn có dùng trong UserManagementController)
     */
    public function assignRole(
        User $auth,
        User $target,
        int $newLevel = null,
        ?int $deptId = null,
        ?int $branchId = null
    ): bool {
        // Không được gán sang cấp ngang / cao hơn mình
        if ($newLevel !== null && $newLevel <= (int) $auth->position_type_id) {
            return false;
        }

        // Đoàn trường: gán cho mọi người
        if ((int) $auth->position_type_id === PositionType::DOAN_TRUONG) {
            return true;
        }

        // Liên chi: chỉ gán 3/4 trong khoa của mình
        if ((int) $auth->position_type_id === PositionType::LIEN_CHI) {
            if (!in_array($newLevel, [PositionType::CHI_DOAN, PositionType::DOAN_VIEN], true)) {
                return false;
            }

            return $deptId && $auth->department_id === $deptId;
        }

        // Chi đoàn: chỉ gán đoàn viên trong chi đoàn mình
        if ((int) $auth->position_type_id === PositionType::CHI_DOAN) {
            return $newLevel === PositionType::DOAN_VIEN
                && $branchId
                && $auth->branch_id === $branchId;
        }

        return false;
    }

    /**
     * Cập nhật thông tin user
     */
    public function update(User $auth, User $target): bool
    {
        // ai cũng sửa được thông tin của chính mình
        if ($auth->id === $target->id) {
            return true;
        }

        // các trường hợp khác: dùng chung rule với view
        return $this->view($auth, $target);
    }
}
