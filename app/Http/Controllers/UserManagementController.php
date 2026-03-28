<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Branch;
use App\Models\Department;
use App\Models\PositionType;
use Illuminate\Http\Request;

class UserManagementController extends Controller
{
    public function index(Request $r)
{
    $this->authorize('viewAny', User::class);

    $auth = $r->user();
    $authLevel = (int) $auth->position_type_id;

    // Base query: load khoa + chi đoàn, bỏ chính mình
    $q = User::query()
        ->with(['department', 'branch'])
        ->where('id', '!=', $auth->id);

    /*
     * Quy ước ID:
     * 1: Đoàn viên
     * 2: Cán bộ chi đoàn
     * 3: Liên chi
     * 4: Đoàn trường
     *
     * Hiển thị:
     *  - Đoàn trường (4): thấy TẤT CẢ user khác
     *  - Liên chi (3):    thấy user trong khoa mình
     *  - Chi đoàn (2):    thấy user trong chi đoàn mình
     *  - Đoàn viên (1):   không xem được list
     */
    switch ($authLevel) {
        case PositionType::DOAN_TRUONG:
            // không lọc thêm gì nữa
            break;

        case PositionType::LIEN_CHI:
            $q->where('department_id', $auth->department_id);
            break;

        case PositionType::CHI_DOAN:
            $q->where('branch_id', $auth->branch_id);
            break;

        default: // Đoàn viên
            $q->whereRaw('1 = 0'); // trả về rỗng
            break;
    }

    // Tìm kiếm
    if ($s = trim((string) $r->get('s'))) {
        $q->where(function ($qq) use ($s) {
            $qq->where('full_name', 'like', "%{$s}%")
               ->orWhere('username', 'like', "%{$s}%")
               ->orWhere('student_code', 'like', "%{$s}%");
        });
    }

    $users = $q->orderBy('full_name')->paginate(20);

    return view('users.index', compact('users'));
}


    // ============ PHÂN QUYỀN ============
    public function editRole(Request $r, User $user)
    {
        $auth = $r->user();  // Lấy user hiện tại

        // Kiểm tra quyền phân quyền - chỉ cho phép phân quyền nếu position_type_id của user hiện tại > của user này
        if ($auth->position_type_id <= $user->position_type_id) {
            abort(403, "Bạn không có quyền phân quyền cho người này.");
        }

        $this->authorize('assignRole', $user);  // Kiểm tra phân quyền theo policy

        // Định nghĩa các cấp phân quyền (cấp có thể phân quyền cho các cấp dưới)
        $allowedLevels = match ($auth->position_type_id) {
            PositionType::DOAN_TRUONG => [PositionType::LIEN_CHI, PositionType::CHI_DOAN, PositionType::DOAN_VIEN],
            PositionType::LIEN_CHI    => [PositionType::CHI_DOAN, PositionType::DOAN_VIEN],
            PositionType::CHI_DOAN    => [PositionType::DOAN_VIEN],
            default => [],
        };

        // Khởi tạo các giá trị deptOptions và branchOptions
        $deptOptions = collect(); 
        $branchOptions = collect();

        // Lấy các department và branch options dựa trên quyền của user hiện tại
        if ($auth->position_type_id === PositionType::DOAN_TRUONG) {
            // Đoàn trường có thể phân quyền cho tất cả các cấp
            $deptOptions = Department::orderBy('name')->get(['id', 'name']);
            $branchOptions = Branch::orderBy('name')->get(['id', 'name', 'department_id']);
        } elseif ($auth->position_type_id === PositionType::LIEN_CHI) {
            // Liên chi chỉ có thể phân quyền cho Chi đoàn trong khoa của mình
            $deptOptions = Department::where('id', $auth->department_id)->get(['id', 'name']);
            $branchOptions = Branch::where('department_id', $auth->department_id)->orderBy('name')->get(['id', 'name', 'department_id']);
        } elseif ($auth->position_type_id === PositionType::CHI_DOAN) {
            // Chi đoàn chỉ có thể phân quyền cho Đoàn viên trong chi đoàn của mình
            $deptOptions = Department::where('id', $auth->department_id)->get(['id', 'name']);
            $branchOptions = Branch::where('id', $auth->branch_id)->get(['id', 'name', 'department_id']);
        }

        return view('users.role', [
            'user' => $user,
            'allowedLevels' => $allowedLevels,
            'deptOptions' => $deptOptions,
            'branchOptions' => $branchOptions,
            'PositionType' => PositionType::class,
        ]);
    }

    public function updateRole(Request $r, User $user)
    {
        $auth = $r->user();

        // Validate the input data
        $data = $r->validate([
            'position_type_id' => 'required|integer|in:1,2,3,4',
            'department_id'    => 'nullable|integer',
            'branch_id'        => 'nullable|integer',
        ]);

        // Prepare the new role data
        $newLevel = (int)$data['position_type_id'];
        $deptId   = $data['department_id'] ?? null;
        $branchId = $data['branch_id'] ?? null;

        // Check if current user has permission to assign this new level
        if ($auth->position_type_id <= $newLevel) {
            abort(403, "Bạn không có quyền phân quyền cho cấp này.");
        }

        // Adjust branch and department logic based on selected level
        if ($newLevel === PositionType::LIEN_CHI) {
            $branchId = null;
        } elseif ($newLevel === PositionType::CHI_DOAN) {
            if ($branchId) $deptId = Branch::where('id', $branchId)->value('department_id');
        } elseif ($newLevel === PositionType::DOAN_VIEN) {
            if ($branchId) $deptId = Branch::where('id', $branchId)->value('department_id');
        } else { // Đoàn trường
            $deptId = null; 
            $branchId = null;
        }

        // Authorize and update the role
        $this->authorize('assignRole', [$user, $newLevel, $deptId, $branchId]);

        $user->update([
            'position_type_id' => $newLevel,
            'department_id'    => $deptId,
            'branch_id'        => $branchId,
        ]);

        return redirect()->route('users.index')->with('ok','Đã phân quyền');
    }
}
