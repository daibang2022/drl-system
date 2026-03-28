<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\AssessmentPeriod;
use App\Models\AssessmentResult;
use App\Models\User;
use App\Models\Department;
use App\Models\Branch;
use App\Services\ResultService;

class ResultAdminController extends Controller
{
    public function index(AssessmentPeriod $period, Request $request)
    {
        // Lọc theo khoa / chi đoàn
        $deptId = $request->integer('department_id');
        $branchId = $request->integer('branch_id');

        // Lấy đúng tên bảng (users hoặc user)
        $userTable = (new User)->getTable();

        // Query kết quả, join với users để lọc & sắp xếp
        $query = AssessmentResult::query()
            ->where('assessment_period_id', $period->id)
            ->join($userTable, "$userTable.id", '=', 'assessment_results.user_id')
            ->with(['user.department', 'user.branch'])
            ->select('assessment_results.*')
            ->orderBy("$userTable.department_id")
            ->orderBy("$userTable.branch_id")
            ->orderBy("$userTable.student_code");

        if ($deptId) {
            $query->where("$userTable.department_id", $deptId);
        }

        if ($branchId) {
            $query->where("$userTable.branch_id", $branchId);
        }

        $list = $query->get();

        // Dropdown khoa
        $departments = Department::orderBy('name')->get();

        // Dropdown chi đoàn (lọc theo khoa nếu có)
        $branches = Branch::query()
            ->when($deptId, fn($q) => $q->where('department_id', $deptId))
            ->orderBy('name')
            ->get();

        // Lấy danh sách tất cả các kỳ để switch
        $allPeriods = AssessmentPeriod::orderBy('academic_year', 'desc')
            ->orderBy('semester', 'desc')
            ->get();

        // Xử lý chuyển kỳ (nếu người dùng chọn kỳ khác từ dropdown)
        $targetPeriodId = $request->input('target_period_id');
        if ($targetPeriodId && $targetPeriodId != $period->id) {
            return redirect()->route('admin.periods.results', [
                'period' => $targetPeriodId,
                'department_id' => $deptId,
                'branch_id' => $branchId
            ]);
        }

        return view('admin.results.index', [
            'period' => $period,
            'list' => $list,
            'departments' => $departments,
            'branches' => $branches,
            'deptId' => $deptId,
            'branchId' => $branchId,
            'allPeriods' => $allPeriods,
        ]);
    }

    /**
     * Tính lại toàn bộ kết quả của 1 kỳ.
     */
    public function computePeriod(AssessmentPeriod $period, ResultService $resultsService)
    {
        // Service tự tìm các user có phiếu & tính kết quả
        $count = $resultsService->computePeriod($period);

        return redirect()
            ->route('admin.periods.results', $period)   // ✅ dùng tên route ĐÚNG
            ->with('ok', 'Đã tính lại kết quả cho ' . $count . ' đoàn viên của kỳ ' . $period->name);
    }
}
