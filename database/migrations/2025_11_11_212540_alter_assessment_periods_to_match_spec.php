<?php
// database/migrations/2025_01_01_000100_alter_assessment_periods_to_match_spec.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::table('assessment_periods', function (Blueprint $t) {
      // semester: string -> enum('1','2')
      $t->enum('semester',['1','2'])->nullable(false)->default('1')->change();

      // academic_year: nếu trước nullable -> yêu cầu NOT NULL
      $t->string('academic_year',20)->nullable(false)->change();

      // start/end/confirm_*: date -> datetime
      $t->dateTime('start_date')->change();
      $t->dateTime('end_date')->change();
      $t->dateTime('confirm_start')->nullable()->change();
      $t->dateTime('confirm_end')->nullable()->change();

      // status: enum('draft','open','closed') -> enum('not_started','open','closed')
      $t->enum('status',['not_started','open','closed'])->default('not_started')->change();

      // confirm_required: default true
      $t->boolean('confirm_required')->default(true)->change();

      // thêm updated_by nếu chưa có
      if (!Schema::hasColumn('assessment_periods','updated_by')) {
        $t->unsignedBigInteger('updated_by')->nullable()->after('created_by');
      }

      // name length 255
      $t->string('name',255)->change();
    });
  }

  public function down(): void {
    // TUỲ CHỌN: không khuyến nghị quay lui
  }
};
