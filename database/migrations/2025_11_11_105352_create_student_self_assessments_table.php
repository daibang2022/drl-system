<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
       // Migration cho bảng student_self_assessments
Schema::create('student_self_assessments', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('user_id');
    $table->unsignedBigInteger('assessment_period_id');
    $table->unsignedBigInteger('criteria_id');
    $table->integer('self_score');
    $table->integer('chi_doan_score')->nullable();  // Điểm do Chi đoàn duyệt
    $table->integer('doan_truong_score')->nullable();  // Điểm do Đoàn trường duyệt
    $table->string('status')->default('draft');  // draft | submitted | reviewed | approved | final
    $table->timestamps();
});

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_self_assessments');
    }
};
