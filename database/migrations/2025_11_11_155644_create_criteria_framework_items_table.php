<?php

// database/migrations/xxxx_xx_xx_xxxxxx_create_criteria_framework_items_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void
{
    if (Schema::hasTable('criteria_framework_items')) return;

    Schema::create('criteria_framework_items', function (Blueprint $t) {
        $t->id();
        $t->unsignedBigInteger('framework_id');
        $t->unsignedBigInteger('criteria_id');
        $t->unsignedInteger('max_points');
        $t->unsignedInteger('sort_order')->default(0);
        $t->unsignedInteger('unit_points')->nullable();
        $t->unsignedInteger('unit_limit')->nullable();
        $t->string('right_note', 255)->nullable();
        $t->timestamps();

        $t->unique(['framework_id','criteria_id']);
        // (Tuỳ chọn) chỉ thêm FK ở môi trường mới
        // $t->foreign('framework_id')->references('id')->on('criteria_frameworks')->cascadeOnDelete();
        // $t->foreign('criteria_id')->references('id')->on('criteria')->restrictOnDelete();
    });
}
public function down(): void
{
    // no-op
}

};
