<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('student_self_assessments', function (Blueprint $table) {
            // Add lien_chi_score and doan_truong_score if not strictly relying on array/json
            // Based on user error, they expect these columns
            if (!Schema::hasColumn('student_self_assessments', 'lien_chi_score')) {
                $table->float('lien_chi_score')->nullable()->after('chi_doan_score');
            }
            if (!Schema::hasColumn('student_self_assessments', 'doan_truong_score')) {
                $table->float('doan_truong_score')->nullable()->after('lien_chi_score');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('student_self_assessments', function (Blueprint $table) {
            //
        });
    }
};
