<?php
// database/migrations/xxxx_xx_xx_xxxxxx_create_assessment_periods_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('assessment_periods', function (Blueprint $t) {
      $t->id();
      $t->string('name', 150);
      $t->string('semester', 20)->nullable();      // VD: HK1, HK2
      $t->string('academic_year', 20)->nullable(); // VD: 2024-2025
      $t->unsignedBigInteger('framework_id')->nullable(); // khung tiêu chí (nếu có)
      $t->unsignedBigInteger('department_id')->nullable(); // NULL = toàn trường
      $t->date('start_date');
      $t->date('end_date');
      $t->enum('status', ['draft','open','closed'])->default('draft');
      $t->boolean('confirm_required')->default(false);
      $t->date('confirm_start')->nullable();
      $t->date('confirm_end')->nullable();
      $t->text('description')->nullable();
      $t->unsignedBigInteger('created_by')->nullable();
      $t->timestamps();

      $t->index(['status','start_date','end_date']);
      $t->index(['department_id']);
    });
  }
  public function down(): void { Schema::dropIfExists('assessment_periods'); }
};
