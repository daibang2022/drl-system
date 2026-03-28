<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\AssessmentPeriod;
use App\Models\StudentSelfAssessment;
use App\Models\User;
use App\Models\PositionType;
use Illuminate\Support\Facades\DB;

class ApproveController extends Controller
{ public function show(AssessmentPeriod $period, User $user)
{
    $auth = auth()->user();

    // Bảo vệ: chỉ xem được đoàn viên trong khoa của mình
    if ((int)$auth->department_id !== (int)$user->department_id) {
        abort(403, 'Bạn không có quyền xem phiếu này.');
    }

    // Lấy dữ liệu tự đánh giá của user trong kỳ này
    $query = StudentSelfAssessment::where('assessment_period_id', $period->id)
        ->where('user_id', $user->id);

    if (!$query->exists()) {
        abort(404, 'Đoàn viên này chưa có phiếu trong kỳ này.');
    }

    // Gom thành 1 object $self cho view dùng (tổng điểm, ngày nộp, trạng thái)
    $submittedAt = $query->max('submitted_at');

    $self = (object) [
        'self_score'   => (int) $query->sum('self_score'),
        'submitted_at' => $submittedAt ? \Carbon\Carbon::parse($submittedAt) : null,
        'status'       => $query->value('status'),
    ];

    return view('approve.show', [
        'period' => $period,
        'user'   => $user,
        'self'   => $self,
    ]);
}

    public function approveUser(Request $request, AssessmentPeriod $period, User $user)
    {
        $auth = $request->user();

        // Chỉ Liên chi được duyệt phiếu của đoàn viên trong khoa của mình
        if ((int) $auth->position_type_id !== PositionType::LIEN_CHI ||
            (int) $auth->department_id !== (int) $user->department_id) {
            abort(403, 'Bạn không có quyền duyệt phiếu này.');
        }

        DB::transaction(function () use ($period, $user) {
            $query = StudentSelfAssessment::where('assessment_period_id', $period->id)
                ->where('user_id', $user->id)
                ->where('status', 'reviewed');   // đã được Chi đoàn duyệt

            // nếu không có bản ghi phù hợp thì thôi, tránh update 0 dòng
            if (!$query->exists()) {
                return;
            }

            $query->update([
                'status' => 'approved',          // Liên chi đã duyệt
            ]);
        });

        return back()->with('ok', 'Đã duyệt phiếu, chuyển lên Đoàn trường.');
    }
}
