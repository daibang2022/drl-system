<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Ví dụ: tính kết quả kỳ ID=1 lúc 01:00 hằng ngày
Schedule::command('drl:compute 1')->dailyAt('01:00')->withoutOverlapping();

// (tuỳ chọn) Truyền từ ENV / config nếu muốn linh hoạt:
// Schedule::command('drl:compute '.config('drl.compute_period_id', 1))->dailyAt('01:30')->withoutOverlapping();

// Ví dụ command mặc định của Laravel (tuỳ thích)
Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Artisan::command('fix:db', function () {
    $table = 'student_self_assessments';
    $this->info("Fixing schema for table: $table");

    // 1. Add Note
    if (!Schema::hasColumn($table, 'note')) {
        $this->info("Adding note column...");
        try {
            Schema::table($table, function ($table) {
                $table->text('note')->nullable();
            });
            $this->info("Added note column.");
        } catch (\Exception $e) {
            $this->error("Error adding note: " . $e->getMessage());
        }
    } else {
        $this->comment("Note column exists.");
    }

    // 2. Add Quantity
    if (!Schema::hasColumn($table, 'quantity')) {
        $this->info("Adding quantity column...");
        try {
            Schema::table($table, function ($table) {
                $table->integer('quantity')->nullable();
            });
            $this->info("Added quantity column.");
        } catch (\Exception $e) {
            $this->error("Error adding quantity: " . $e->getMessage());
        }
    } else {
        $this->comment("Quantity column exists.");
    }

    // 3. Modify Score Type (MySQL only check)
    $driver = DB::connection()->getDriverName();
    if ($driver === 'mysql') {
        $this->info("Attempting to change score types to DOUBLE on MySQL...");
        $cols = ['self_score', 'chi_doan_score', 'lien_chi_score', 'doan_truong_score', 'system_score'];
        foreach ($cols as $c) {
            try {
                DB::statement("ALTER TABLE $table MODIFY $c DOUBLE NULL DEFAULT 0");
                $this->info("Modified $c to DOUBLE.");
            } catch (\Exception $e) {
                $this->error("Error modifying $c: " . $e->getMessage());
            }
        }
    } else {
        $this->comment("Driver is $driver. Skipping raw SQL type modification.");
    }

    $this->info("Database fix completed.");
});
