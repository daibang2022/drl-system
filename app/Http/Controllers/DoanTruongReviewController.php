<?php

namespace App\Http\Controllers;

use App\Models\AssessmentPeriod;
use App\Models\StudentSelfAssessment;
use App\Models\User;
use App\Models\PositionType;
use Illuminate\Http\Request;

class DoanTruongReviewController extends Controller
{
    /**
     * Trang danh sách duyệt phiếu cấp Đoàn trường (xem toàn trường)
     */
    public function index(Request $request)
    {
        $auth = auth()->user();
        if ((int) ($auth->position_type_id ?? 0) !== PositionType::DOAN_TRUONG) {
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
                'departmentId' => 0,
                'departments' => [],
                'statusMap' => [],
                'status' => null,
                'keyword' => null,
            ]);
        }

        // ====== Filter ======
        $status = $request->input('status');
        $keyword = trim($request->input('q', ''));
        $departmentId = (int) $request->input('department_id', 0); // Lọc theo Khoa

        $departments = \App\Models\Department::orderBy('name')->get(); // Cho dropdown filter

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
            // Lọc theo khoa nếu có chọn
            ->when($departmentId > 0, function ($q) use ($departmentId) {
                $q->where('u.department_id', $departmentId);
            })
            // Chỉ lấy đoàn viên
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
        // Đoàn trường: pending là 'approved' (đã được Liên chi duyệt)
        $pending = (clone $base)->where('s.status', 'approved')->count();
        $approved = (clone $base)->where('s.status', 'final')->count();
        $returned = (clone $base)->where('s.status', 'returned')->count();

        // List
        $listQuery = clone $base;

        if ($status === 'pending') {
            $listQuery->where('s.status', 'approved'); // Chờ Đoàn trường (đã qua LC)
        } elseif ($status === 'approved') {
            $listQuery->where('s.status', 'final');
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
            'reviewed' => ['text' => 'Chờ Liên chi duyệt', 'type' => 'info'], // CĐ đã chấm
            'approved' => ['text' => 'Chờ Đoàn trường', 'type' => 'warning'], // LC đã chấm
            'final' => ['text' => 'Hoàn tất', 'type' => 'success'],
            'returned' => ['text' => 'Bị trả về', 'type' => 'danger'],
        ];

        // Service xếp loại (nếu cần hiển thị loại dự kiến theo điểm Trường)
        $service = app(\App\Services\ResultService::class);
        $list->getCollection()->transform(function ($row) use ($service) {
            // Ưu tiên điểm trường -> liên chi -> chi đoàn -> tự chấm
            $score = $row->doan_truong_score ?? $row->lien_chi_score ?? $row->chi_doan_score ?? $row->self_score;
            $row->final_class = $service->classify((int) $score);
            return $row;
        });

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
     * Lấy bản ghi đại diện (optional)
     */
    protected function getRepresentative(AssessmentPeriod $period, User $user): StudentSelfAssessment
    {
        return StudentSelfAssessment::where('assessment_period_id', $period->id)
            ->where('user_id', $user->id)
            ->orderByDesc('id')      // luôn lấy bản ghi mới nhất
            ->firstOrFail();
    }

    /**
     * Xem chi tiết phiếu cấp Đoàn trường
     */
    public function show(AssessmentPeriod $period, User $user)
    {
        $auth = auth()->user();

        // Chỉ Đoàn trường được vào
        if ((int) ($auth->position_type_id ?? 0) !== PositionType::DOAN_TRUONG) {
            abort(403, 'Bạn không có quyền truy cập trang này.');
        }

        // Lấy tất cả items
        $items = StudentSelfAssessment::with('criteria')
            ->where('assessment_period_id', $period->id)
            ->where('user_id', $user->id)
            ->get();

        if ($items->isEmpty()) {
            abort(404, 'Không tìm thấy phiếu.');
        }

        $self = $items->first();

        // Phiếu phải qua Liên chi rồi (status >= approved)
        if (!in_array($self->status, ['approved', 'final', 'returned'], true)) {
            // Chưa đến bước Đoàn trường
            abort(403, 'Phiếu này chưa được Liên chi chuyển lên.');
        }

        if ($items->isNotEmpty()) {
            $totalSelfScore = $items->sum('self_score');
            $totalChiDoanScore = $items->sum(fn($i) => $i->chi_doan_score ?? $i->self_score);
            $totalLienChiScore = $items->sum(fn($i) => $i->lien_chi_score ?? $i->chi_doan_score ?? $i->self_score);
            $totalDoanTruongScore = $items->sum(fn($i) => $i->doan_truong_score ?? $i->lien_chi_score ?? $i->chi_doan_score ?? $i->self_score);
        } else {
            $totalSelfScore = 0;
            $totalChiDoanScore = 0;
            $totalLienChiScore = 0;
            $totalDoanTruongScore = 0;
        }

        return view('final.show', compact(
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
     * Đoàn trường chốt điểm: approved => final
     */
    public function finalize(AssessmentPeriod $period, User $user)
    {
        $auth = auth()->user();
        if ((int) ($auth->position_type_id ?? 0) !== PositionType::DOAN_TRUONG) {
            abort(403, 'Bạn không có quyền chốt điểm.');
        }

        $items = StudentSelfAssessment::where('assessment_period_id', $period->id)
            ->where('user_id', $user->id)
            ->get();

        if ($items->isEmpty())
            abort(404);

        $first = $items->first();

        // Chỉ chốt khi Liên chi đã duyệt xong
        if ($first->status === 'approved') {

            // Lưu điểm Đoàn trường (nếu có input)
            $inputItems = request()->input('items', []);

            // Quick Approve Flag
            $isQuickApprove = request()->boolean('quick_approve');

            foreach ($items as $item) {
                if (isset($inputItems[$item->id]['doan_truong_score'])) {
                    // Có input thủ công từ form "Duyệt chi tiết"
                    $newScore = (float) $inputItems[$item->id]['doan_truong_score'];
                    $item->doan_truong_score = $newScore;
                } else {
                    // AUTO-FILL logic
                    if ($isQuickApprove) {
                        // DUYỆT NHANH: Luôn lấy điểm từ cấp dưới (cascade)
                        $item->doan_truong_score = $item->lien_chi_score ?? $item->chi_doan_score ?? $item->self_score;
                    } elseif ($item->doan_truong_score === null || $item->doan_truong_score == 0) {
                        // Chưa có điểm ĐOÀN TRƯỜNG (null hoặc 0) → lấy điểm cấp dưới
                        $item->doan_truong_score = $item->lien_chi_score ?? $item->chi_doan_score ?? $item->self_score;
                    }
                    // Nếu đã có điểm (> 0) và KHÔNG phải duyệt nhanh → giữ nguyên
                }
                // Update status
                $item->status = 'final';
                $item->save();
            }

            // Calculate final score and classification
            $finalScore = $items->sum('doan_truong_score');
            $service = app(\App\Services\ResultService::class);
            $classification = $service->classify((int) $finalScore);

            // Send notifications to all levels below
            // Notify Liên chi
            if ($user->department_id) {
                $lienChiLeaders = \App\Models\User::where('department_id', $user->department_id)
                    ->where('position_type_id', 3) // 3 = Liên chi
                    ->get();

                foreach ($lienChiLeaders as $leader) {
                    $leader->notify(new \App\Notifications\DoanTruongFinalizedNotification($user, $period, $finalScore, $classification));
                }
            }

            // Notify Chi đoàn
            if ($user->branch_id) {
                $chiDoanLeaders = \App\Models\User::where('branch_id', $user->branch_id)
                    ->where('position_type_id', 2) // 2 = Chi đoàn
                    ->get();

                foreach ($chiDoanLeaders as $leader) {
                    $leader->notify(new \App\Notifications\DoanTruongFinalizedNotification($user, $period, $finalScore, $classification));
                }
            }

            // Notify Student
            $user->notify(new \App\Notifications\DoanTruongFinalizedNotification($user, $period, $finalScore, $classification));
        }

        // Redirect logic: Quick Approve OR redirect_to=index => go to List
        if ($isQuickApprove || request()->input('redirect_to') === 'index') {
            return redirect()->route('final.index', ['period_id' => $period->id])
                ->with('ok', 'Đã chốt nhanh (Đoàn trường) thành công cho ' . $user->full_name);
        }

        return redirect()
            ->route('final.show', ['period' => $period->id, 'user' => $user->id])
            ->with('ok', 'Đã chốt điểm rèn luyện (cấp Đoàn trường) cho đoàn viên ' . $user->full_name);
    }

    /**
     * Đoàn trường trả phiếu về (cho Liên chi / Chi đoàn / SV)
     */
    public function sendBack(AssessmentPeriod $period, User $user, Request $request)
    {
        $auth = auth()->user();
        if ((int) ($auth->position_type_id ?? 0) !== PositionType::DOAN_TRUONG) {
            abort(403, 'Bạn không có quyền chốt điểm.');
        }

        $items = StudentSelfAssessment::where('assessment_period_id', $period->id)
            ->where('user_id', $user->id)
            ->get();

        if ($items->isEmpty())
            return back();

        foreach ($items as $item) {
            $item->status = 'returned';
            $item->return_note = $request->input('reason');
            $item->save();
        }

        // Notify Student
        $user->notify(new \App\Notifications\AssessmentReturnedNotification($user, $period, $request->input('reason'), 'Đoàn trường'));

        return back()->with('ok', 'Đã trả về phiếu (cấp Đoàn trường) cho đoàn viên ' . $user->full_name);
    }
}
