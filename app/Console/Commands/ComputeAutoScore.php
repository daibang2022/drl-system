<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Models\StudentSelfAssessment;
use App\Models\AssessmentPeriod;
use App\Services\AutoScoringService;
use App\Services\ResultService;

class ComputeAutoScore extends Command
{
    protected $signature = 'drl:auto-score
        {period : ID kỳ đánh giá}
        {--user= : Chỉ tính cho user_id cụ thể}
        {--finalize : Đánh dấu đã tính xong (tùy chọn)}';

    protected $description = 'Tính điểm tự động cho kỳ đánh giá và cập nhật kết quả.';

    public function handle(AutoScoringService $auto, ResultService $result)
    {
        $periodId = (int) $this->argument('period');
        $userId   = $this->option('user') ? (int) $this->option('user') : null;

        $period = AssessmentPeriod::findOrFail($periodId);

        $q = StudentSelfAssessment::with(['criteria','period'])
            ->where('assessment_period_id', $periodId);

        if ($userId) {
            $q->where('user_id', $userId);
        }

        $total = (clone $q)->count();
        if ($total === 0) {
            $this->warn('Không có bản tự đánh giá nào để tính.');
            return self::SUCCESS;
        }

        $bar = $this->output->createProgressBar($total);
        $bar->start();

        $affectedUsers = [];

        $q->chunkById(200, function ($rows) use ($auto, $bar, &$affectedUsers) {
            DB::transaction(function () use ($rows, $auto, $bar, &$affectedUsers) {
                foreach ($rows as $ass) {
                    ['score' => $sys, 'explain' => $exp] = $auto->computeForAssessment($ass);
                    $ass->system_score   = $sys;
                    $ass->system_explain = $exp;
                    $ass->computed_at    = now();
                    $ass->save();

                    $affectedUsers[$ass->user_id] = true;
                    $bar->advance();
                }
            });
        });

        // Tính lại kết quả tổng hợp cho các đoàn viên bị ảnh hưởng
        $countUsers = 0;
        foreach (array_keys($affectedUsers) as $uid) {
            $result->computeAndUpsert($periodId, $uid);
            $countUsers++;
        }

        $bar->finish();
        $this->newLine(2);
        $this->info("Đã tính auto-score cho kỳ #{$periodId}. Cập nhật kết quả cho {$countUsers} đoàn viên.");

        if ($this->option('finalize')) {
            StudentSelfAssessment::where('assessment_period_id', $periodId)
                ->whereIn('status', ['approved','final'])
                ->update(['computed_at' => now()]);
            $this->info('Đã đánh dấu finalized.');
        }

        return self::SUCCESS;
    }
}
