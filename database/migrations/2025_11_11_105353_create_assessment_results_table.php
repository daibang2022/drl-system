<?php

// database/migrations/2025_01_01_000001_create_assessment_results_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('assessment_results', function (Blueprint $t) {
      $t->id();
      $t->unsignedBigInteger('assessment_period_id');
      $t->unsignedBigInteger('user_id');
      $t->unsignedBigInteger('department_id')->nullable();
      $t->unsignedBigInteger('branch_id')->nullable();

      $t->unsignedInteger('total_self_score')->default(0);
      $t->unsignedInteger('total_reviewer_score')->default(0);
      $t->integer('conduct_points')->default(0);
      $t->unsignedInteger('final_total')->default(0); // 0..100

      $t->string('classification', 20)->nullable(); // Xuất sắc|Tốt|...
      $t->enum('status', ['draft','awaiting_confirmation','agreed','locked'])->default('draft');

      $t->json('breakdown_json')->nullable();
      $t->timestamp('last_computed_at')->nullable();
      $t->timestamp('published_at')->nullable();

      $t->timestamps();

      $t->unique(['assessment_period_id','user_id'], 'period_user_unique');
      $t->index(['assessment_period_id','department_id']);
      $t->index(['assessment_period_id','branch_id']);
    });
  }
  public function down(): void {
    Schema::dropIfExists('assessment_results');
  }
};
