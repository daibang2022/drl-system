<?php

namespace App\Http\Controllers;

use App\Models\AssessmentPeriod;
use App\Models\PositionType;
use App\Models\StudentSelfAssessment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReviewController extends Controller
{
    /**
     * Danh sách phiếu trong chi đoàn của cán bộ đang đăng nhập
     */
    public function index(AssessmentPeriod $period)
    {
        $auth = auth()->user();

        // Chỉ cho cán bộ chi đoàn
        if ((int) $auth->position_type_id !== PositionType::CHI_DOAN) {
            abort(403, 'Chỉ cán bộ chi đoàn mới được xem trang này.');
        }

        $list = StudentSelfAssessment::query()
            ->where('assessment_period_id', $period->id)
            ->whereHas('user', function ($q) use ($auth) {
                $q->where('branch_id', $auth->branch_id);
            })
            ->whereIn('status', ['submitted', 'reviewed'])
            ->with(['user', 'criteria'])
            ->paginate(20);

        return view('review.index', compact('list', 'period'));
    }

    /**
     * Duyệt nhanh 1 đoàn viên (nút "Duyệt" trên dashboard)
     * POST /periods/{period}/review/user/{user}
     */
    public function approveUser(Request $request, AssessmentPeriod $period, User $user)
    {
        $auth = $request->user();

        // Chỉ cán bộ chi đoàn + cùng chi đoàn mới được duyệt
        if (
            (int) $auth->position_type_id !== PositionType::CHI_DOAN ||
            (int) $auth->branch_id !== (int) $user->branch_id
        ) {
            abort(403, 'Bạn không có quyền duyệt đoàn viên này.');
        }

        DB::transaction(function () use ($period, $user) {
            StudentSelfAssessment::query()
                ->where('assessment_period_id', $period->id)
                ->where('user_id', $user->id)
                ->where('status', 'submitted')      // chỉ duyệt phiếu đã gửi
                ->update([
                    'status'         => 'reviewed',  // chi đoàn đã duyệt
                    'chi_doan_score' => DB::raw('self_score'),
                ]);
        });

        return back()->with(
            'ok',
            'Đã xét duyệt đoàn viên: ' . ($user->full_name ?? $user->username)
        );
    }
}
