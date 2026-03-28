<?php

namespace App\Http\Controllers;

use App\Models\AssessmentPeriod;
use App\Models\StudentSelfAssessment;
use App\Models\User;
use App\Models\PositionType;
use Illuminate\Http\Request;

class LienChiReviewController extends Controller
{
    /**
     * Trang danh sách duyệt phiếu cấp Liên chi (theo Khoa)
     */
    public function index(Request $request)
    {
        $auth = auth()->user();
        if ((int) ($auth->position_type_id ?? 0) !== PositionType::LIEN_CHI || !$auth->department_id) {
            abort(403, 'Bạn không có quyền truy cập trang này.');
        }

        // ====== Chọn kỳ (period) ======
        $periods = AssessmentPeriod::orderByDesc('academic_year')
            ->orderByDesc('semester')
            ->get();

        $periodId = (int) $request->input('period_id', $periods->first()->id ?? 0);
        $current = $periods->firstWhere('id', $periodId);

        if (!$current) {
            return view('review.school-index', [
                'periods' => $periods,
                'current' => null,
                'periodId' => 0,
                'total' => 0,
                'pending' => 0,
                'approved' => 0,
                'returned' => 0,
                'list' => collect(),
                'departmentId' => $auth->department_id,
                'departments' => [],
                'statusMap' => [],
                'status' => null,
                'keyword' => null,
            ]);
        }

        // ====== Filter ======
        $status = $request->input('status');
        $keyword = trim($request->input('q', ''));

        // Liên chi chỉ được xem khoa mình
        $departmentId = $auth->department_id;

        $ssaTable = (new StudentSelfAssessment)->getTable();
        $userTable = (new User)->getTable();

        // Subquery max ID
        $latestSub = StudentSelfAssessment::query()
            ->selectRaw('MAX(id) as id')
            ->where('assessment_period_id', $periodId)
            ->groupBy('user_id');

        $base = StudentSelfAssessment::query()
            ->from("$ssaTable as s")
            ->joinSub($latestSub, 'latest', function ($join) {
                $join->on('latest.id', '=', 's.id');
            })
            ->join("$userTable as u", 'u.id', '=', 's.user_id')
            ->join('branches as b', 'b.id', '=', 'u.branch_id')
            ->where('s.assessment_period_id', $periodId)
            ->where('u.department_id', $departmentId) // ONLY THIS DEPT
            ->where('u.position_type_id', PositionType::DOAN_VIEN)
            ->selectRaw("
                s.id,
                s.user_id,
                s.status,
                (SELECT SUM(self_score) FROM student_self_assessments WHERE user_id = s.user_id AND assessment_period_id = s.assessment_period_id) as self_score,
                (SELECT SUM(chi_doan_score) FROM student_self_assessments WHERE user_id = s.user_id AND assessment_period_id = s.assessment_period_id) as chi_doan_score,
                (SELECT SUM(lien_chi_score) FROM student_self_assessments WHERE user_id = s.user_id AND assessment_period_id = s.assessment_period_id) as lien_chi_score,
                (SELECT SUM(doan_truong_score) FROM student_self_assessments WHERE user_id = s.user_id AND assessment_period_id = s.assessment_period_id) as doan_truong_score,
                s.submitted_at,
                u.student_code,
                u.full_name,
                b.name as class_name,
                u.department_id
            ");

        // Stats
        $total = (clone $base)->count();
        // Liên chi: pending là 'reviewed' (đã được Chi đoàn chấm)
        $pending = (clone $base)->where('s.status', 'reviewed')->count();

        $approved = (clone $base)->whereIn('s.status', ['approved', 'final'])->count();
        $returned = (clone $base)->where('s.status', 'returned')->count();

        // List
        $listQuery = clone $base;

        if ($status === 'pending') {
            $listQuery->where('s.status', 'reviewed');
        } elseif ($status === 'approved') {
            $listQuery->whereIn('s.status', ['approved', 'final']);
        } elseif ($status === 'returned') {
            $listQuery->where('s.status', 'returned');
        }

        if ($keyword !== '') {
            $listQuery->where(function ($q) use ($keyword) {
                $q->where('u.student_code', 'like', "%{$keyword}%")
                    ->orWhere('u.full_name', 'like', "%{$keyword}%");
            });
        }

        $list = $listQuery
            ->orderBy('u.student_code')
            ->paginate(20)
            ->withQueryString();

        // Map status
        $statusMap = [
            'submitted' => ['text' => 'Chờ C.Đoàn duyệt', 'type' => 'neutral'],
            'reviewed' => ['text' => 'Chờ Liên chi duyệt', 'type' => 'warning'], // Cần duyệt ngay
            'approved' => ['text' => 'Đã duyệt (Chờ Trường)', 'type' => 'success'],
            'final' => ['text' => 'Hoàn tất', 'type' => 'success'],
            'returned' => ['text' => 'Bị trả về', 'type' => 'danger'],
        ];

        // Service xếp loại
        $service = app(\App\Services\ResultService::class);
        $list->getCollection()->transform(function ($row) use ($service) {
            $score = $row->doan_truong_score ?? $row->lien_chi_score ?? $row->chi_doan_score ?? $row->self_score;
            $row->final_class = $service->classify((int) $score);
            return $row;
        });

        // Departments rỗng vì LC ko dc chọn khoa khác
        $departments = [];

        return view('review.school-index', compact(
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
            'keyword',
            'departmentId',
            'departments'
        ));
    }
    /**
     * Lấy bản ghi tự đánh giá MỚI NHẤT của 1 SV trong 1 kỳ (để lấy status chung)
     * Trả về 1 item đại diện (thường là cái mới nhất)
     */
    protected function getRepresentative(AssessmentPeriod $period, User $user): StudentSelfAssessment
    {
        return StudentSelfAssessment::where('assessment_period_id', $period->id)
            ->where('user_id', $user->id)
            ->orderByDesc('id')              // lấy bản ghi mới nhất
            ->firstOrFail();
    }

    /**
     * Xem chi tiết phiếu cấp Liên chi
     */
    public function show(AssessmentPeriod $period, User $user)
    {
        $auth = auth()->user();

        // Chỉ cho tài khoản Liên chi, có department_id
        if ((int) ($auth->position_type_id ?? 0) !== PositionType::LIEN_CHI || !$auth->department_id) {
            abort(403, 'Bạn không có quyền truy cập trang này.');
        }

        // Phải cùng khoa với đoàn viên
        if ((int) $user->department_id !== (int) $auth->department_id) {
            abort(403, 'Đoàn viên không thuộc khoa bạn quản lý.');
        }

        // Lấy list item
        $items = StudentSelfAssessment::with('criteria')
            ->where('assessment_period_id', $period->id)
            ->where('user_id', $user->id)
            ->get();

        if ($items->isEmpty()) {
            abort(404, 'Không có dữ liệu phiếu.');
        }

        $self = $items->first(); // Lấy 1 dòng làm đại diện status

        // Tuỳ bạn muốn chặt chẽ tới đâu, ở đây chỉ cho Liên chi xem khi Chi đoàn đã chấm
        // (tức là status đã >= reviewed)
        if (!in_array($self->status, ['reviewed', 'approved', 'returned', 'final'], true)) {
            // Chưa tới bước Liên chi
            abort(403, 'Phiếu này chưa được Chi đoàn chuyển lên.');
        }

        if ($items->isNotEmpty()) {
            $totalSelfScore = $items->sum('self_score');
            $totalChiDoanScore = $items->sum(fn($i) => $i->chi_doan_score ?? $i->self_score);
            $totalLienChiScore = $items->sum(fn($i) => $i->lien_chi_score ?? $i->chi_doan_score ?? $i->self_score);
            $totalDoanTruongScore = $items->sum('doan_truong_score');
        } else {
            $totalSelfScore = 0;
            $totalChiDoanScore = 0;
            $totalLienChiScore = 0;
            $totalDoanTruongScore = 0;
        }

        return view('approve.show', compact(
            'period',
            'user',
            'self',
            'items',
            'totalSelfScore',
            'totalChiDoanScore',
            'totalLienChiScore',
            'totalDoanTruongScore'
        ));
    }

    /**
     * Liên chi duyệt: chuyển từ reviewed => approved
     */
    public function approve(AssessmentPeriod $period, User $user)
    {
        $auth = auth()->user();
        if ((int) ($auth->position_type_id ?? 0) !== PositionType::LIEN_CHI) {
            abort(403, 'Bạn không có quyền duyệt cấp Liên chi.');
        }

        // Lấy tất cả items
        $items = StudentSelfAssessment::where('assessment_period_id', $period->id)
            ->where('user_id', $user->id)
            ->get();

        if ($items->isEmpty()) {
            return back()->with('error', 'Không tìm thấy dữ liệu.');
        }

        // Lấy 1 dòng đại diện để check status
        $first = $items->first();

        // Chỉ cho phép nâng trạng thái khi đã được Chi đoàn chấm xong (reviewed)
        // Hoặc có thể cho phép sửa lại khi đã approved? 
        // Ở đây giả sử chỉ cho duyệt khi đang là reviewed.
        if ($first->status === 'reviewed') {

            // Lưu điểm Liên chi (nếu có input)
            $inputItems = request()->input('items', []);

            // Quick Approve Flag
            $isQuickApprove = request()->boolean('quick_approve');

            foreach ($items as $item) {
                // Update từng dòng
                if (isset($inputItems[$item->id]['lien_chi_score'])) {
                    // Có input thủ công từ form "Duyệt chi tiết"
                    $newScore = (float) $inputItems[$item->id]['lien_chi_score'];
                    $item->lien_chi_score = $newScore;
                } else {
                    // AUTO-FILL logic
                    if ($isQuickApprove) {
                        // DUYỆT NHANH: Luôn lấy điểm từ cấp dưới
                        $item->lien_chi_score = $item->chi_doan_score ?? $item->self_score;
                    } elseif ($item->lien_chi_score === null || $item->lien_chi_score == 0) {
                        // Chưa có điểm LIÊN CHI (null hoặc 0) → lấy điểm cấp dưới
                        $item->lien_chi_score = $item->chi_doan_score ?? $item->self_score;
                    }
                    // Nếu đã có điểm (> 0) và KHÔNG phải duyệt nhanh → giữ nguyên
                }

                // Update status cho TẤT CẢ item
                $item->status = 'approved';
                $item->save();
            }

            // Send notifications after approval
            // UP: Notify Đoàn trường
            $doanTruongLeaders = \App\Models\User::where('position_type_id', 4)->get(); // 4 = Đoàn trường

            foreach ($doanTruongLeaders as $leader) {
                $leader->notify(new \App\Notifications\LienChiApprovedNotification($user, $period, 'up'));
            }

            // DOWN: Notify Chi đoàn + Student
            $chiDoanLeaders = \App\Models\User::where('branch_id', $user->branch_id)
                ->where('position_type_id', 2) // 2 = Chi đoàn
                ->get();

            foreach ($chiDoanLeaders as $leader) {
                $leader->notify(new \App\Notifications\LienChiApprovedNotification($user, $period, 'down'));
            }

            $user->notify(new \App\Notifications\LienChiApprovedNotification($user, $period, 'down'));
        }

        // Redirect logic: Quick Approve OR redirect_to=index => go to List
        if ($isQuickApprove || request()->input('redirect_to') === 'index') {
            return redirect()->route('approve.index', ['period_id' => $period->id])
                ->with('ok', 'Đã duyệt nhanh (Liên chi) thành công cho ' . $user->full_name);
        }

        return redirect()
            ->route('approve.show', ['period' => $period->id, 'user' => $user->id])
            ->with('ok', 'Đã duyệt phiếu (cấp Liên chi) cho đoàn viên ' . $user->full_name);
    }

    /**
     * Liên chi trả về cho Chi đoàn / đoàn viên
     */
    public function sendBack(AssessmentPeriod $period, User $user, Request $request)
    {
        $auth = auth()->user();
        if ((int) ($auth->position_type_id ?? 0) !== PositionType::LIEN_CHI) {
            abort(403, 'Bạn không có quyền duyệt cấp Liên chi.');
        }

        $items = StudentSelfAssessment::where('assessment_period_id', $period->id)
            ->where('user_id', $user->id)
            ->get();

        if ($items->isEmpty())
            return back();

        // Cập nhật status = returned cho toàn bộ
        foreach ($items as $item) {
            $item->status = 'returned';
            $item->return_note = $request->input('reason');
            $item->save();
        }

        // Notify Student
        $user->notify(new \App\Notifications\AssessmentReturnedNotification($user, $period, $request->input('reason'), 'Liên chi'));

        return redirect()
            ->route('approve.show', ['period' => $period->id, 'user' => $user->id])
            ->with('ok', 'Đã trả về phiếu (cấp Liên chi) cho đoàn viên ' . $user->full_name);
    }
}
