<?php

namespace App\Http\Controllers;

use App\Models\AssessmentPeriod;
use App\Models\AssessmentResult;
use App\Models\User;
use App\Models\PositionType;
use App\Notifications\ResultDisagreedNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ResultConfirmController extends Controller
{
    /**
     * Hiển thị trang xác nhận kết quả
     */
    public function show(AssessmentPeriod $period)
    {
        $userId = auth()->id();

        // Lấy kết quả đánh giá của user trong kỳ này
        $res = AssessmentResult::where('assessment_period_id', $period->id)
            ->where('user_id', $userId)
            ->first();

        if (!$res) {
            return redirect()->route('dashboard')
                ->with('error', 'Chưa có kết quả đánh giá cho kỳ này.');
        }

        // Kiểm tra đã xác nhận chưa
        $confirmed = DB::table('assessment_result_confirmations')
            ->where('result_id', $res->id)
            ->where('user_id', $userId)
            ->exists();

        if ($confirmed) {
            return redirect()->route('dashboard')
                ->with('ok', 'Bạn đã xác nhận kết quả rồi.');
        }

        return view('results.confirm', compact('res', 'period'));
    }

    /**
     * Xử lý xác nhận kết quả
     */
    public function confirm(Request $request, AssessmentPeriod $period)
    {
        $request->validate([
            'choice' => 'required|in:agree,disagree',
            'note' => 'nullable|string|max:1000',
        ]);

        $userId = auth()->id();

        // Lấy kết quả
        $res = AssessmentResult::where('assessment_period_id', $period->id)
            ->where('user_id', $userId)
            ->first();

        if (!$res) {
            return back()->with('error', 'Không tìm thấy kết quả đánh giá.');
        }

        // Kiểm tra đã xác nhận chưa
        $exists = DB::table('assessment_result_confirmations')
            ->where('result_id', $res->id)
            ->where('user_id', $userId)
            ->exists();

        if ($exists) {
            return redirect()->route('dashboard')
                ->with('ok', 'Bạn đã xác nhận kết quả rồi.');
        }

        // Lưu xác nhận
        DB::table('assessment_result_confirmations')->insert([
            'result_id' => $res->id,
            'assessment_period_id' => $period->id,
            'user_id' => $userId,
            'choice' => $request->choice,
            'note' => $request->note,
            'confirmed_at' => now(),
            'confirm_ip' => $request->ip(),
            'confirm_user_agent' => $request->userAgent(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $message = $request->choice === 'agree'
            ? 'Cảm ơn bạn đã xác nhận đồng ý với kết quả.'
            : 'Đã ghi nhận ý kiến của bạn. Chúng tôi sẽ xem xét lại.';

        // Nếu không đồng ý, gửi thông báo cho Chi đoàn
        if ($request->choice === 'disagree') {
            $this->notifyChiDoan($period, $res, $request->note);
        }

        return redirect()->route('dashboard')
            ->with('ok', $message);
    }

    /**
     * Gửi thông báo cho Chi đoàn (lớp) khi student không đồng ý kết quả
     */
    private function notifyChiDoan(AssessmentPeriod $period, AssessmentResult $result, $note = null)
    {
        // Lấy thông tin student
        $student = User::find(auth()->id());

        // Lấy cán bộ Chi đoàn của student (theo branch_id)
        $chiDoanUsers = User::where('position_type_id', PositionType::CHI_DOAN)
            ->where('branch_id', $student->branch_id)
            ->where('status', 'active')
            ->get();

        // Gửi thông báo cho từng cán bộ Chi đoàn
        foreach ($chiDoanUsers as $chiDoan) {
            $chiDoan->notify(new ResultDisagreedNotification($student, $period, $result, $note));
        }

        // Log
        \Log::info("Đã gửi thông báo về kết quả không đồng ý từ user #{$student->id} đến {$chiDoanUsers->count()} cán bộ Chi đoàn");
    }
}
