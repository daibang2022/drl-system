<?php
namespace App\Services;

use App\Models\StudentSelfAssessment;
use App\Models\ConductScore;

class AutoScoringService
{
    public function computeForAssessment(StudentSelfAssessment $ass): array
    {
        $crit = $ass->criteria;
        if (!$crit || !$crit->is_automatic) {
            return ['score' => null, 'explain' => null];
        }

        $max = (int)($crit->auto_max_points ?? 0);

        if ($crit->auto_method === 'conduct_sum') {
            $period = $ass->period;
            $sum = ConductScore::where('user_id', $ass->user_id)
                ->where('status', 'approved')
                ->whereBetween('submitted_at', [$period->start_date, $period->end_date])
                ->sum('points');

            $score = max(0, min($max, (int)$sum));
            return ['score' => $score, 'explain' => ['method' => 'conduct_sum', 'raw' => (int)$sum, 'max' => $max]];
        }

        return ['score' => 0, 'explain' => ['method' => 'none']];
    }
}
