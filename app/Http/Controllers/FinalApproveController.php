<?php

namespace App\Http\Controllers;

use App\Models\AssessmentPeriod;
use App\Models\StudentSelfAssessment;
use App\Models\User;
use App\Models\PositionType;
use Illuminate\Http\Request;

class FinalApproveController extends Controller
{
    public function show(AssessmentPeriod $period, User $user)
    {
        $auth = auth()->user();

        // Nếu bạn muốn, có thể giới hạn theo khoa; ở đây Đoàn trường xem được hết
        // if ((int)$auth->department_id !== (int)$user->department_id) abort(403);

        $query = StudentSelfAssessment::where('assessment_period_id', $period->id)
            ->where('user_id', $user->id);

        if (!$query->exists()) {
            abort(404, 'Đoàn viên này chưa có phiếu trong kỳ này.');
        }

        $submittedAt = $query->max('submitted_at');

        $self = (object) [
            'self_score' => (int) $query->sum('self_score'),
            'submitted_at' => $submittedAt ? \Carbon\Carbon::parse($submittedAt) : null,
            'status' => $query->value('status'),
        ];

        return view('final.show', [
            'period' => $period,
            'user' => $user,
            'self' => $self,
        ]);
    }

    public function finalizeUser(Request $request, AssessmentPeriod $period, User $user)
    {
        $auth = $request->user();

        if ((int) $auth->position_type_id !== PositionType::DOAN_TRUONG) {
            abort(403);
        }

        StudentSelfAssessment::where('assessment_period_id', $period->id)
            ->where('user_id', $user->id)
            ->where('status', 'approved') // đã qua Liên chi
            ->update(['status' => 'final']);

        return back()->with('ok', 'Đã duyệt cuối.');
    }
}
