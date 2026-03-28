<?php

// database/migrations/xxxx_xx_xx_xxxxxx_create_criteria_framework_items_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    if (!Schema::hasTable('criteria_framework_items')) {
      Schema::create('criteria_framework_items', function(Blueprint $t){
        $t->id();
        $t->unsignedBigInteger('framework_id');
        $t->unsignedBigInteger('criteria_id');
        $t->unsignedInteger('max_points');
        $t->unsignedInteger('sort_order')->default(0);
        $t->timestamps();
        $t->unique(['framework_id','criteria_id']);
      });
    }
  }
  public function down(): void {
    Schema::dropIfExists('criteria_framework_items');
  }
};
