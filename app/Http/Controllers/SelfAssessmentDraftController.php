<?php

// app/Http/Controllers/SelfAssessmentDraftController.php
namespace App\Http\Controllers;

use App\Http\Requests\StoreSelfAssessmentDraftRequest;
use App\Models\StudentSelfAssessment;
use App\Models\SystemLog;
use Illuminate\Support\Facades\DB;

class SelfAssessmentDraftController extends Controller
{
    public function store(StoreSelfAssessmentDraftRequest $request, $period)
    {
        $userId = $request->user()->id;
        $periodId = (int) $period;
        $limits = $request->limits(); // [criteria_id => max_points]

        DB::transaction(function () use ($request, $userId, $periodId, $limits) {
            $gpa = $request->input('gpa'); // Get GPA from request

            foreach ($request->validated()['items'] as $row) {
                $criteriaId = (int) $row['criteria_id'];
                $max = (int) ($limits[$criteriaId] ?? 100);
                $score = min($max, max(0, (int) $row['self_score']));

                StudentSelfAssessment::updateOrCreate(
                    [
                        'user_id' => $userId,
                        'assessment_period_id' => $periodId,
                        'criteria_id' => $criteriaId,
                    ],
                    [
                        'self_score' => $score,
                        'gpa' => $gpa, // Save GPA for each assessment
                        'note' => $row['note'] ?? null,
                        'status' => 'draft',
                    ]
                );
            }
        });

        SystemLog::create([
            'user_id' => $userId,
            'action' => 'self_save',
            'module' => 'assessment',
            'description' => "Lưu nháp tự đánh giá kỳ #{$periodId}",
            'ip_address' => request()->ip(),
            'user_agent' => (string) request()->userAgent(),
            'status' => 'success',
            'created_at' => now(),
        ]);

        return back()->with('ok', 'Đã lưu nháp tự đánh giá.');
    }
}
