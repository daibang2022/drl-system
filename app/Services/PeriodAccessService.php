<?php
// app/Services/PeriodAccessService.php

namespace App\Services;

use App\Models\AssessmentPeriod;
use Illuminate\Support\Collection;
use Illuminate\Support\Carbon;

class PeriodAccessService
{
    /**
     * Lấy các kỳ "đang dùng được" (now_open) và "sắp tới" (upcoming) cho user hiện tại.
     * - Tôn trọng kích hoạt theo khoa (department_period_activation) nếu tồn tại.
     * - Nếu period.department_id != user.department_id => bỏ qua (không liên quan).
     * - Nếu period.department_id = null => áp dụng cho toàn trường.
     */
    public function relevantForUser($user, int $upcomingDays = 30): array
    {
        $now = now();
        $deptId = $user->department_id;

        // Tải periods + activation của chính khoa người dùng (nếu có)
        $periods = AssessmentPeriod::with(['activations' => function ($q) use ($deptId) {
                $q->where('department_id', $deptId);
            }])
            ->whereIn('status', ['open', 'not_started'])
            ->orderBy('start_date')
            ->get();

        $nowOpen = collect();
        $upcoming = collect();

        foreach ($periods as $p) {
            // Lọc phạm vi: nếu period chỉ áp dụng cho 1 khoa khác => bỏ
            if (!is_null($p->department_id) && (int)$p->department_id !== (int)$deptId) {
                continue;
            }

            // Áp dụng cửa sổ: ưu tiên local nếu có, ngược lại dùng global
            $act = $p->activations->first();
            $windowStart = $act?->local_start_date ?: $p->start_date;
            $windowEnd   = $act?->local_end_date   ?: $p->end_date;

            // Kỳ đang usable cho SV (và status phải "open")
            $isNowOpen = ($p->status === 'open') && $now->between($windowStart, $windowEnd);

            if ($isNowOpen) {
                $nowOpen->push($this->decorate($p, $windowStart, $windowEnd));
                continue;
            }

            // Kỳ sắp tới (bắt đầu trong N ngày tới)
            $soon = $now->copy()->addDays($upcomingDays);
            if ($windowStart->gt($now) && $windowStart->lte($soon)) {
                $upcoming->push($this->decorate($p, $windowStart, $windowEnd));
            }
        }

        return [
            'now_open' => $nowOpen,
            'upcoming' => $upcoming,
        ];
    }

    /**
     * Tóm tắt cho quản trị (Đoàn trường)
     */
    public function adminSummary(): array
    {
        $totalOpen = AssessmentPeriod::where('status','open')->count();
        $totalNotStarted = AssessmentPeriod::where('status','not_started')->count();
        $totalClosed = AssessmentPeriod::where('status','closed')->count();

        $openList = AssessmentPeriod::where('status','open')->orderBy('start_date')->limit(8)->get();

        return compact('totalOpen','totalNotStarted','totalClosed','openList');
    }

    private function decorate(AssessmentPeriod $p, $winStart, $winEnd): array
    {
        return [
            'id' => $p->id,
            'name' => $p->name,
            'academic_year' => $p->academic_year,
            'semester' => $p->semester,
            'status' => $p->status,
            'global_start' => $p->start_date,
            'global_end'   => $p->end_date,
            'window_start' => $winStart,
            'window_end'   => $winEnd,
            'requires_confirm' => $p->confirm_required,
            'confirm_window' => [
                'start' => $p->confirm_start,
                'end'   => $p->confirm_end,
            ],
        ];
    }
}
