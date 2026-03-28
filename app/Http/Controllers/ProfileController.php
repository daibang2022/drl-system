<?php

namespace App\Http\Controllers;

use App\Models\AssessmentResult;
use App\Models\StudentSelfAssessment;
use App\Models\AssessmentPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();

        // Lấy tất cả các kỳ đánh giá, sắp xếp mới nhất trước
        $allPeriods = AssessmentPeriod::orderByDesc('id')->get();

        $histories = $allPeriods->map(function ($period) use ($user) {
            // 1. Check kết quả đã công bố (AssessmentResult)
            $result = AssessmentResult::where('assessment_period_id', $period->id)
                ->where('user_id', $user->id)
                ->whereNotNull('published_at')
                ->first();

            if ($result) {
                // Đã có kết quả chính thức -> dùng luôn
                $result->setRelation('period', $period);
                // Đảm bảo có classification hoặc status
                if (!$result->classification) {
                    $result->classification = $result->status ?? 'Hoàn thành';
                }
                return $result;
            }

            // 2. Check phiếu tự đánh giá (StudentSelfAssessment)
            $submission = StudentSelfAssessment::where('assessment_period_id', $period->id)
                ->where('user_id', $user->id)
                ->first();

            // Tạo object kết quả giả lập
            $dummy = new AssessmentResult();
            $dummy->setRelation('period', $period);

            if ($submission) {
                $dummy->final_total = $submission->self_score . ' (Tự chấm)';
                $dummy->classification = 'Đang chờ duyệt (' . $submission->status . ')';
                $dummy->status = $submission->status;
            } else {
                $dummy->final_total = '-';
                $dummy->classification = 'Chưa tham gia';
                $dummy->status = 'not_joined';
            }

            return $dummy;
        });

        return view('profile.index', compact('user', 'histories'));
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'full_name' => 'required|string|max:100',
            'student_code' => 'nullable|string|max:20',
            'gpa' => 'nullable|numeric|min:0|max:4',
            'class_name' => 'nullable|string|max:50',
            'branch_name' => 'nullable|string|max:100',
        ]);

        $user->update($data);

        return back()->with('success', 'Đã cập nhật thông tin cá nhân.');
    }

    public function updatePassword(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'current_password' => 'required',
            'password' => 'required|confirmed|min:8',
        ]);

        if (!Hash::check($data['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Mật khẩu hiện tại không đúng.']);
        }

        $user->password = Hash::make($data['password']);
        $user->save();

        return back()->with('success', 'Đổi mật khẩu thành công.');
    }
}
