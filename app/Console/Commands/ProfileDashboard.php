<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ProfileDashboard extends Command
{
    protected $signature = 'profile:dashboard';
    protected $description = 'Profile dashboard queries to find slow ones';

    public function handle()
    {
        DB::enableQueryLog();

        $start = microtime(true);

        // Simulate dashboard request
        $request = request();
        $controller = app(\App\Http\Controllers\DashboardController::class);

        try {
            $controller->dashboard($request);
        } catch (\Exception $e) {
            $this->error('Error: ' . $e->getMessage());
        }

        $end = microtime(true);
        $totalTime = ($end - $start) * 1000;

        $queries = DB::getQueryLog();

        $this->info("Total execution time: {$totalTime}ms");
        $this->info("Total queries: " . count($queries));
        $this->newLine();

        // Sort by time
        usort($queries, fn($a, $b) => $b['time'] <=> $a['time']);

        $this->info("Top 10 slowest queries:");
        foreach (array_slice($queries, 0, 10) as $i => $query) {
            $this->line(($i + 1) . ". {$query['time']}ms - " . substr($query['query'], 0, 100));
        }

        return 0;
    }
}
