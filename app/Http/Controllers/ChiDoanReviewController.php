<?php

namespace App\Http\Controllers;

use App\Models\AssessmentPeriod;
use App\Models\StudentSelfAssessment;
use App\Models\User;
use App\Models\PositionType;
use Illuminate\Http\Request;

class ChiDoanReviewController extends Controller
{
    /**
     * Trang danh sách duyệt phiếu cấp Chi đoàn
     */
    public function index(Request $request)
    {
        $auth = auth()->user();
        $posId = (int) ($auth->position_type_id ?? 0);

        // Chỉ cho cán bộ chi đoàn cùng chi đoàn
        if (!$auth->branch_id || $posId !== PositionType::CHI_DOAN) {
            abort(403, 'Bạn không có quyền truy cập trang này.');
        }

        // ====== Chọn kỳ (period) ======
        $periods = AssessmentPeriod::orderByDesc('academic_year')
            ->orderByDesc('semester')
            ->get();

        $periodId = (int) $request->input('period_id', $periods->first()->id ?? 0);
        $current = $periods->firstWhere('id', $periodId);

        if (!$current) {
            // Không có kỳ hợp lệ -> trả về view rỗng cho dễ debug
            return view('review.branch-index', [
                'periods' => $periods,
                'current' => null,
                'periodId' => 0,
                'total' => 0,
                'pending' => 0,
                'approved' => 0,
                'returned' => 0,
                'list' => collect(),
                'statusMap' => [],
                'status' => null,
                'keyword' => null,
            ]);
        }

        // ====== Filter khác ======
        $status = $request->input('status');      // all | pending | approved | returned
        $keyword = trim($request->input('q', '')); // MSSV / Họ tên

        $ssaTable = (new StudentSelfAssessment)->getTable(); // student_self_assessments
        $userTable = (new User)->getTable();                  // users

        /**
         * Subquery: id bản ghi MỚI NHẤT của mỗi user trong kỳ này
         * -> tránh bị lặp 2–3 dòng / MSSV
         */
        $latestSub = StudentSelfAssessment::query()
            ->selectRaw('MAX(id) as id')
            ->where('assessment_period_id', $periodId)
            ->groupBy('user_id');

        // Base query: chỉ lấy bản ghi mới nhất của từng đoàn viên trong chi đoàn
        $base = StudentSelfAssessment::query()
            ->from("$ssaTable as s")
            ->joinSub($latestSub, 'latest', function ($join) {
                $join->on('latest.id', '=', 's.id');
            })
            ->join("$userTable as u", 'u.id', '=', 's.user_id')
            ->where('s.assessment_period_id', $periodId)
            ->where('u.branch_id', $auth->branch_id)
            ->where('u.position_type_id', PositionType::DOAN_VIEN)
            ->selectRaw("
                s.id,
                s.user_id,
                s.status,
                (SELECT SUM(self_score) FROM student_self_assessments WHERE user_id = s.user_id AND assessment_period_id = s.assessment_period_id) as review_score,
                (SELECT SUM(chi_doan_score) FROM student_self_assessments WHERE user_id = s.user_id AND assessment_period_id = s.assessment_period_id) as chi_doan_score,
                (SELECT SUM(lien_chi_score) FROM student_self_assessments WHERE user_id = s.user_id AND assessment_period_id = s.assessment_period_id) as lien_chi_score,
                (SELECT SUM(doan_truong_score) FROM student_self_assessments WHERE user_id = s.user_id AND assessment_period_id = s.assessment_period_id) as doan_truong_score,
                s.submitted_at,
                u.student_code,
                u.full_name,
                u.branch_id
            ");

        // ====== Thống kê 4 ô trên đầu ======
        $total = (clone $base)->count();
        $pending = (clone $base)->where('s.status', 'submitted')->count();
        // Chi đoàn coi "đã duyệt" là từ reviewed trở lên
        $approved = (clone $base)->whereIn('s.status', ['reviewed', 'approved', 'final'])->count();
        $returned = (clone $base)->where('s.status', 'returned')->count();

        // ====== Query cho bảng (áp dụng filter) ======
        $listQuery = clone $base;

        if ($status === 'pending') {
            $listQuery->where('s.status', 'submitted');
        } elseif ($status === 'approved') {
            $listQuery->whereIn('s.status', ['reviewed', 'approved', 'final']);
        } elseif ($status === 'returned') {
            $listQuery->where('s.status', 'returned');
        }

        if ($keyword !== '') {
            // dùng alias u. cho chắc
            $listQuery->where(function ($q) use ($keyword) {
                $q->where('u.student_code', 'like', "%{$keyword}%")
                    ->orWhere('u.full_name', 'like', "%{$keyword}%");
            });
        }

        \Illuminate\Support\Facades\DB::enableQueryLog();

        $list = $listQuery
            ->orderBy('u.student_code')
            ->paginate(20)
            ->withQueryString();

        \Illuminate\Support\Facades\Log::info("ChiDoan Query:", \Illuminate\Support\Facades\DB::getQueryLog());


        // Gắn thêm xếp loại dự kiến theo điểm tự đánh giá
        $service = app(\App\Services\ResultService::class);
        $list->getCollection()->transform(function ($row) use ($service) {
            $row->self_class = $service->classify((int) $row->review_score);
            return $row;
        });

        // Map trạng thái -> text + màu
        $statusMap = [
            'submitted' => ['text' => 'Chờ Chi đoàn duyệt', 'type' => 'warning'],
            'reviewed' => ['text' => 'Đã duyệt (Chi đoàn)', 'type' => 'info'],
            'approved' => ['text' => 'Đã duyệt Liên chi', 'type' => 'success'],
            'final' => ['text' => 'Hoàn tất (Đoàn trường)', 'type' => 'success'],
            'returned' => ['text' => 'Bị trả về', 'type' => 'danger'],
        ];

        return view('review.branch-index', compact(
            'periods',
            'current',
            'periodId',
            'total',
            'pending',
            'approved',
            'returned',
            'list',
            'statusMap',
            'status',
            'keyword'
        ));
    }

    /**
     * Lấy bản ghi tự đánh giá MỚI NHẤT của 1 SV trong 1 kỳ
     */
    protected function latestSelf(AssessmentPeriod $period, User $user): StudentSelfAssessment
    {
        return StudentSelfAssessment::where('assessment_period_id', $period->id)
            ->where('user_id', $user->id)
            ->orderByDesc('id') // bản ghi mới nhất
            ->firstOrFail();
    }

    /**
     * Xem chi tiết 1 phiếu
     */
    public function show(AssessmentPeriod $period, User $user)
    {
        $auth = auth()->user();
        $posId = (int) ($auth->position_type_id ?? 0);

        if (
            !$auth->branch_id ||
            $posId !== PositionType::CHI_DOAN ||
            (int) $auth->branch_id !== (int) $user->branch_id
        ) {
            abort(403);
        }

        // 1. Xác định Framework
        $frameworkId = $period->framework_id;
        if (!$frameworkId) {
            $frameworkId = \App\Models\CriteriaFramework::where('academic_year', $period->academic_year)
                ->where('semester', $period->semester)
                ->value('id');
        }

        if (!$frameworkId) {
            abort(404, 'Chưa có khung tiêu chí cho kỳ này.');
        }

        // 2. Lấy cấu trúc Sections
        $sections = \App\Models\FrameworkSection::where('framework_id', $frameworkId)
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->with([
                'items' => fn($q) => $q->orderBy('sort_order'),
                'items.criteria',
                'children' => fn($q) => $q->orderBy('sort_order'),
                'children.items' => fn($q) => $q->orderBy('sort_order'),
                'children.items.criteria'
            ])
            ->get();

        // 3. Lấy dữ liệu đánh giá của SV
        $assessments = StudentSelfAssessment::where('assessment_period_id', $period->id)
            ->where('user_id', $user->id)
            ->get()
            ->keyBy('criteria_id');

        // Lấy thông tin chung từ 1 bản ghi bất kỳ (để biết ngày nộp, trạng thái...)
        // Nếu chưa có record nào thì $self sẽ null -> view cần handle
        $self = $assessments->first();

        if ($self) {
            // Tính lại tổng điểm và lấy ngày nộp mới nhất từ toàn bộ các dòng
            $totalSelfScore = $assessments->sum('self_score');
            $totalChiDoanScore = $assessments->sum(fn($i) => $i->chi_doan_score ?? $i->self_score);
            $totalLienChiScore = $assessments->sum('lien_chi_score');
            $totalDoanTruongScore = $assessments->sum('doan_truong_score');

            $self->submitted_at = $assessments->max('submitted_at');
        } else {
            $totalSelfScore = 0;
            $totalChiDoanScore = 0;
            $totalLienChiScore = 0;
            $totalDoanTruongScore = 0;
            $totalDoanTruongScore = 0;
        }

        // 4. Lấy thông tin xác nhận (nếu có) để hiển thị lý do không đồng ý
        $confirmation = null;
        // Tìm kết quả đã công bố tương ứng
        $result = \App\Models\AssessmentResult::where('assessment_period_id', $period->id)
            ->where('user_id', $user->id)
            ->first();

        if ($result) {
            $confirmation = \Illuminate\Support\Facades\DB::table('assessment_result_confirmations')
                ->where('result_id', $result->id)
                ->where('user_id', $user->id)
                ->first();
        }

        return view('review.show', compact(
            'period',
            'user',
            'sections',
            'assessments',
            'self',
            'totalSelfScore',
            'totalChiDoanScore',
            'totalLienChiScore',
            'totalDoanTruongScore',
            'confirmation'
        ));
    }

    /**
     * Duyệt phiếu (Chi đoàn) -> cập nhật điểm -> submitted => reviewed
     */
    public function approve(AssessmentPeriod $period, User $user, Request $request)
    {
        $auth = auth()->user();
        $posId = (int) ($auth->position_type_id ?? 0);

        if (
            !$auth->branch_id ||
            $posId !== PositionType::CHI_DOAN ||
            (int) $auth->branch_id !== (int) $user->branch_id
        ) {
            abort(403);
        }

        // Lấy danh sách item
        $items = StudentSelfAssessment::where('assessment_period_id', $period->id)
            ->where('user_id', $user->id)
            ->get();

        if ($items->isEmpty()) {
            return back()->with('error', 'Không tìm thấy dữ liệu.');
        }

        // Cập nhật điểm (nếu có gửi lên)
        $inputItems = $request->input('items', []);

        // Check Quick Approve flag
        $isQuickApprove = $request->boolean('quick_approve');

        foreach ($items as $item) {
            // Force update status cho tất cả các bản ghi của user trong kỳ này

            if (isset($inputItems[$item->id]['chi_doan_score'])) {
                // Có input thủ công từ form "Duyệt chi tiết"
                $newScore = (float) $inputItems[$item->id]['chi_doan_score'];
                $item->chi_doan_score = $newScore;
            } else {
                // AUTO-FILL logic
                if ($isQuickApprove) {
                    // DUYỆT NHANH: Luôn lấy điểm tự chấm, bất kể chi_doan_score hiện tại
                    $item->chi_doan_score = $item->self_score;
                } elseif ($item->chi_doan_score === null || $item->chi_doan_score == 0) {
                    // Chưa có điểm CHI ĐOÀN (null hoặc 0) → lấy điểm tự chấm
                    $item->chi_doan_score = $item->self_score;
                }
                // Nếu đã có điểm từ họp xét (> 0) và KHÔNG phải duyệt nhanh → giữ nguyên
            }

            $item->status = 'reviewed';
            $item->save();
        }

        // Send notifications after approval
        // UP: Notify Liên chi
        $lienChiLeaders = \App\Models\User::where('department_id', $user->department_id)
            ->where('position_type_id', 3) // 3 = Liên chi
            ->get();

        foreach ($lienChiLeaders as $leader) {
            $leader->notify(new \App\Notifications\ChiDoanApprovedNotification($user, $period, 'up'));
        }

        // DOWN: Notify Student
        $user->notify(new \App\Notifications\ChiDoanApprovedNotification($user, $period, 'down'));

        // Logic Redirect
        // If Quick Approve OR redirect_to=index, return to List
        // Otherwise go to Detail page
        if ($isQuickApprove || $request->input('redirect_to') === 'index') {
            return redirect()->route('review.index', ['period_id' => $period->id])
                ->with('ok', 'Đã duyệt nhanh và lưu điểm (lấy điểm tự chấm) cho đoàn viên ' . $user->full_name);
        }

        // Return to Detail page instead of back
        return redirect()->route('review.show', ['period' => $period->id, 'user' => $user->id])
            ->with('ok', 'Đã duyệt và lưu điểm cho đoàn viên ' . $user->full_name);
    }

    /**
     * Trả về phiếu (Chi đoàn)
     */
    public function return(AssessmentPeriod $period, User $user, Request $request)
    {
        $auth = auth()->user();
        $posId = (int) ($auth->position_type_id ?? 0);

        if (
            !$auth->branch_id ||
            $posId !== PositionType::CHI_DOAN ||
            (int) $auth->branch_id !== (int) $user->branch_id
        ) {
            abort(403);
        }

        // $self = $this->latestSelf($period, $user); // OLD BUGGY LOGIC

        $items = StudentSelfAssessment::where('assessment_period_id', $period->id)
            ->where('user_id', $user->id)
            ->get();

        if ($items->isEmpty()) {
            return back()->with('error', 'Không tìm thấy dữ liệu.');
        }

        foreach ($items as $item) {
            $item->status = 'returned';
            $item->return_note = $request->input('reason');
            $item->save();
        }

        // Notify Student
        $user->notify(new \App\Notifications\AssessmentReturnedNotification($user, $period, $request->input('reason'), 'Chi đoàn'));

        return back()->with('ok', 'Đã trả về phiếu cho đoàn viên ' . $user->full_name);
    }
}
