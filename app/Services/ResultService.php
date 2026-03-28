<?php

namespace App\Services;

use App\Models\AssessmentPeriod;
use App\Models\AssessmentResult;
use App\Models\StudentSelfAssessment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ResultService
{
    /**
     * Tính & upsert kết quả cho 1 user trong 1 kỳ
     */
    public function computeAndUpsert(int $userId, AssessmentPeriod $period): ?AssessmentResult
    {
        // Lấy tất cả phiếu tự đánh giá của user trong kỳ này
        $assessments = StudentSelfAssessment::query()
            ->where('assessment_period_id', $period->id)
            ->where('user_id', $userId)
            ->get();

        // Nếu user này chưa có phiếu nào thì thôi
        if ($assessments->isEmpty()) {
            return null;
        }

        // Tính điểm
        $selfTotal = 0;

        $chiDoanTotal = 0;
        $hasChiDoan = false;

        $lienChiTotal = 0;
        $hasLienChi = false;

        $doanTruongTotal = 0;
        $hasDoanTruong = false;

        $finalTotalRaw = 0;

        foreach ($assessments as $as) {
            $s = (float) $as->self_score;
            $selfTotal += $s;

            // Aggregation for display columns (referencing stored DB values)
            if ($as->chi_doan_score !== null) {
                $chiDoanTotal += (float) $as->chi_doan_score;
                $hasChiDoan = true;
            }
            if ($as->lien_chi_score !== null) {
                $lienChiTotal += (float) $as->lien_chi_score;
                $hasLienChi = true;
            }
            if ($as->doan_truong_score !== null) {
                $doanTruongTotal += (float) $as->doan_truong_score;
                $hasDoanTruong = true;
            }

            // Priority Logic for FINAL TOTAL
            if ($as->doan_truong_score !== null) {
                $finalTotalRaw += (float) $as->doan_truong_score;
            } elseif ($as->lien_chi_score !== null) {
                $finalTotalRaw += (float) $as->lien_chi_score;
            } elseif ($as->chi_doan_score !== null) {
                $finalTotalRaw += (float) $as->chi_doan_score;
            } else {
                $finalTotalRaw += $s;
            }
        }

        // Review score = (Final - Self) approxi
        $reviewTotal = max(0, $finalTotalRaw - $selfTotal);

        // Nếu không dùng bảng conduct_scores thì để 0
        $conduct = 0;

        // Tổng cuối cùng, kẹp 0..100
        $finalTotal = max(0, min(100, $finalTotalRaw + $conduct));

        // Xếp loại
        $class = $this->classify($finalTotal);

        // Tìm user; nếu không tồn tại thì bỏ qua để khỏi lỗi $user->id
        $user = User::find($userId);
        if (!$user) {
            return null;
        }

        return DB::transaction(function () use ($period, $user, $selfTotal, $chiDoanTotal, $hasChiDoan, $lienChiTotal, $hasLienChi, $doanTruongTotal, $hasDoanTruong, $reviewTotal, $conduct, $finalTotal, $class) {
            return AssessmentResult::updateOrCreate(
                [
                    'assessment_period_id' => $period->id,
                    'user_id' => $user->id,
                ],
                [
                    'department_id' => $user->department_id,
                    'branch_id' => $user->branch_id,
                    'total_self_score' => $selfTotal,
                    'total_chi_doan_score' => $hasChiDoan ? $chiDoanTotal : null,
                    'total_lien_chi_score' => $hasLienChi ? $lienChiTotal : null,
                    'total_doan_truong_score' => $hasDoanTruong ? $doanTruongTotal : null,
                    'total_reviewer_score' => $reviewTotal,
                    'conduct_points' => $conduct,
                    'final_total' => $finalTotal,
                    'final_class' => $class,
                ]
            );
        });
    }

    /**
     * Tính toàn bộ kết quả cho 1 kỳ
     */
    public function computePeriod(AssessmentPeriod $period): int
    {
        $count = 0;

        StudentSelfAssessment::query()
            ->select('user_id')
            ->where('assessment_period_id', $period->id)
            ->whereIn('status', ['approved', 'final'])   // chỉnh theo flow thực tế của bạn
            ->distinct()
            ->chunkById(500, function ($chunk) use (&$count, $period) {
                foreach ($chunk as $row) {
                    // ĐÚNG THỨ TỰ: userId trước, period sau
                    $this->computeAndUpsert((int) $row->user_id, $period);
                    $count++;
                }
            }, 'user_id');

        return $count;
    }

    /**
     * Công bố kết quả kỳ
     */
    public function publishPeriod(int $periodId, bool $requireConfirm = true): int
    {
        $q = AssessmentResult::where('assessment_period_id', $periodId);
        $updated = 0;

        $q->chunkById(500, function ($chunk) use (&$updated, $requireConfirm) {
            foreach ($chunk as $res) {
                $res->published_at = now();
                if ($res->status === 'draft') {
                    $res->status = $requireConfirm ? 'awaiting_confirmation' : 'locked';
                }
                $res->save();
                $updated++;
            }
        });

        return $updated;
    }

    /**
     * Phân loại kết quả theo thang điểm chuẩn
     */
    public function classify(int $score): ?string
    {
        if ($score >= 90)
            return 'Xuất sắc';
        if ($score >= 80)
            return 'Tốt';
        if ($score >= 65)
            return 'Khá';
        if ($score >= 50)
            return 'Trung bình';
        return 'Yếu';
    }
}
