<?php
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;

Route::get('/fix-db-schema', function () {
    $driver = DB::getConnection()->getDriverName();
    $table = 'student_self_assessments';
    $log = [];

    // 1. Add missing columns
    if (!Schema::hasColumn($table, 'note')) {
        if ($driver === 'sqlite') {
            DB::statement("ALTER TABLE $table ADD COLUMN note TEXT");
        } else {
            DB::statement("ALTER TABLE $table ADD note TEXT NULL");
        }
        $log[] = "Added 'note' column.";
    }

    if (!Schema::hasColumn($table, 'quantity')) {
        if ($driver === 'sqlite') {
            DB::statement("ALTER TABLE $table ADD COLUMN quantity INTEGER");
        } else {
            DB::statement("ALTER TABLE $table ADD quantity INT NULL");
        }
        $log[] = "Added 'quantity' column.";
    }

    // 2. Change score columns to FLOAT/DOUBLE
    $scoreCols = [
        'self_score',
        'chi_doan_score',
        'lien_chi_score',
        'doan_truong_score',
        'system_score'
    ];

    if ($driver === 'mysql') {
        foreach ($scoreCols as $col) {
            DB::statement("ALTER TABLE $table MODIFY $col DOUBLE NULL DEFAULT 0");
            $log[] = "Modified $col to DOUBLE.";
        }
    } elseif ($driver === 'sqlite') {
        $log[] = "SQLite detected. Column type modification skipped (complex). Ensure input is integer for now or perform manual migration.";
    } else {
        $log[] = "Driver $driver not fully supported for type change via this script.";
    }

    return response()->json([
        'status' => 'success',
        'driver' => $driver,
        'actions' => $log
    ]);
});
