<?php

namespace App\Http\Controllers;

use App\Models\AssessmentPeriod;
use App\Models\AssessmentResult;
use App\Models\StudentSelfAssessment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MyResultController extends Controller
{
    /**
     * Xem kết quả cá nhân của user
     */
    public function show(AssessmentPeriod $period)
    {
        try {
            $userId = auth()->id();

            // Lấy kết quả từ AssessmentResult
            $result = AssessmentResult::where('assessment_period_id', $period->id)
                ->where('user_id', $userId)
                ->first();

            // Lấy phiếu tự đánh giá
            $assessment = StudentSelfAssessment::where('assessment_period_id', $period->id)
                ->where('user_id', $userId)
                ->first();

            // Kiểm tra đã xác nhận chưa
            $confirmed = null;
            if ($result) {
                $confirmed = DB::table('assessment_result_confirmations')
                    ->where('result_id', $result->id)
                    ->where('user_id', $userId)
                    ->first();
            }

            return view('my-result.show', compact('period', 'result', 'assessment', 'confirmed'));
        } catch (\Exception $e) {
            \Log::error('MyResultController error: ' . $e->getMessage());
            \Log::error($e->getTraceAsString());

            return redirect()->route('dashboard')
                ->with('error', 'Có lỗi xảy ra: ' . $e->getMessage());
        }
    }
}
