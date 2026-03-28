<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSelfAssessmentDraftRequest;
use App\Models\AssessmentPeriod;
use App\Models\DepartmentPeriodActivation;
use App\Models\StudentSelfAssessment;
use App\Models\SystemLog;
use App\Models\Criteria;
use App\Services\AutoScoringService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Arr;

class SelfAssessmentController extends Controller
{
    /**
     * Trang nhập tự đánh giá.
     */
    public function index($periodId)
    {
        $user = auth()->user(); // Lấy thông tin người dùng hiện tại
        $deptId = $user->department_id; // Lấy ID khoa của người dùng
        $branchId = $user->branch_id; // Lấy ID chi đoàn của người dùng

        // Lấy kỳ đánh giá từ cơ sở dữ liệu
        $period = AssessmentPeriod::with(['framework.items.criteria'])->findOrFail($periodId);

        // Kiểm tra nếu kỳ đánh giá có trạng thái 'open'
        $local = DepartmentPeriodActivation::where([
            'assessment_period_id' => $periodId,
            'department_id' => $deptId,
        ])->first();

        $today = now()->toDateString();
        $globalOk = ($period->status === 'open') && $this->dateBetween($today, $period->start_date, $period->end_date);

        // Kiểm tra cửa sổ nộp theo khoa
        $localOk = $local ? $this->dateBetween($today, $local->local_start_date, $local->local_end_date) : true;

        // Kiểm tra xem có thể nộp hay không
        $canSubmit = $globalOk && $localOk;

        // Lấy các tiêu chí từ framework
        $framework = $period->framework;
        $items = $framework ? $framework->items()->with('criteria')->orderBy('sort_order')->get() : collect();

        // Lấy dữ liệu tự chấm của người dùng trong kỳ
        $userKey = $this->userColumnName(); // Lấy tên cột định danh người dùng
        $mine = StudentSelfAssessment::where('assessment_period_id', $period->id)
            ->where($userKey, $user->id)
            ->get()
            ->keyBy('criteria_id');

        // Nhóm các tiêu chí theo loại (category)
        $groups = $items->groupBy(function ($item) {
            return $item->criteria->category ?? 'Khác';
        });

        // Tên nhóm tiêu chí
        $catNames = [
            'I' => 'Chấp hành',
            'II' => 'Học tập',
            'III' => 'Đạo đức/Lối sống',
            'IV' => 'Hoạt động/Đoàn thể',
            'V' => 'Khác',
        ];

        // Truyền dữ liệu vào view
        return view('self.index', [
            'period' => $period,
            'canSubmit' => $canSubmit,
            'items' => $items,
            'mine' => $mine,
            'groups' => $groups,
            'catNames' => $catNames,
            'user' => $user,  // Truyền thông tin người dùng vào view
        ]);
    }

    /**
     * Trả về tên cột định danh người dùng trong bảng self assessments.
     */
    private function userColumnName(): string
    {
        if (Schema::hasColumn('student_self_assessments', 'user_id')) {
            return 'user_id';
        }
        if (Schema::hasColumn('student_self_assessments', 'student_id')) {
            return 'student_id';
        }
        abort(500, "Bảng student_self_assessments thiếu cột user_id/student_id.");
    }

    /**
     * Kiểm tra cửa sổ thời gian nộp (global + local theo khoa).
     * Ném 403 nếu không được phép nộp.
     */
    private function ensureSubmissionWindow(int $periodId): void
    {
        $user = auth()->user();
        $deptId = $user->department_id;

        $period = AssessmentPeriod::findOrFail($periodId);
        $local = DepartmentPeriodActivation::where([
            'assessment_period_id' => $periodId,
            'department_id' => $deptId,
        ])->first();

        $today = now()->toDateString();

        $globalOk = ($period->status === 'open') && $this->dateBetween($today, $period->start_date, $period->end_date);
        $localOk = $local ? $this->dateBetween($today, $local->local_start_date, $local->local_end_date) : true;

        abort_unless($globalOk && $localOk, 403, 'Đợt đánh giá hiện không mở để nộp.');
    }

    /**
     * Kiểm tra $date có nằm trong [start, end] (YYYY-MM-DD) — bỏ qua đầu/cuối nếu null.
     */
    private function dateBetween(string $date, ?string $start, ?string $end): bool
    {
        if ($start && $date < $start) return false;
        if ($end && $date > $end) return false;
        return true;
    }
}
