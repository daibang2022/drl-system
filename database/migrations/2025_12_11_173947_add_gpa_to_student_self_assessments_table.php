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
            $table->decimal('gpa', 3, 2)->nullable()->after('user_id')->comment('GPA học kỳ (0.00 - 4.00)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('student_self_assessments', function (Blueprint $table) {
            $table->dropColumn('gpa');
        });
    }
};
