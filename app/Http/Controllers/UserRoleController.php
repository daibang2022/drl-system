<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Department;
use App\Models\Branch;
use Illuminate\Http\Request;

class UserRoleController extends Controller
{
    // Trang form phân quyền
    public function edit(User $user)
    {
        $current = auth()->user();

        // Các cấp phân quyền: 1 = Đoàn trường, 2 = Khoa, 3 = Chi đoàn, 4 = Đoàn viên
        $levels = [1, 2, 3, 4];

        // Tính các cấp được phép gán dựa theo cấp hiện tại
        // Ví dụ: Đoàn trường (1) -> [1,2,3,4], Khoa (2) -> [2,3,4], Chi đoàn (3) -> [3,4]
        $allowedLevels = array_values(array_filter($levels, function ($lv) use ($current) {
            if (!$current) {
                return false;
            }

            // Đoàn trường nhìn thấy tất cả
            if ((int) $current->position_type_id === 1) {
                return true;
            }

            // Chỉ được gán cấp "bằng hoặc thấp hơn" mình (số lớn hơn)
            return $lv >= (int) $current->position_type_id;
        }));

        $deptOptions = Department::orderBy('name')->get();
        $branchOptions = Branch::orderBy('name')->get();

        return view('users.role', [
            'user' => $user,
            'allowedLevels' => $allowedLevels,
            'deptOptions' => $deptOptions,
            'branchOptions' => $branchOptions,
        ]);
    }

    // Lưu phân quyền
    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'position_type_id' => ['required', 'integer'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'position_name' => ['nullable', 'string', 'max:255'],
        ]);

        $user->update($data);

        return redirect()
            ->route('users.index')
            ->with('success', 'Cập nhật phân quyền thành công!');
    }
}
