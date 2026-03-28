<?php

// app/Console/Commands/ComputeAssessmentResults.php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\ResultService;

class ComputeAssessmentResults extends Command
{
    protected $signature = 'drl:compute {period}';
    protected $description = 'Compute assessment results for a period';

    public function handle(ResultService $svc)
    {
        $periodId = (int)$this->argument('period');
        $cnt = $svc->computePeriod($periodId);
        $this->info("Computed results for {$cnt} users.");
        return self::SUCCESS;
    }
}

