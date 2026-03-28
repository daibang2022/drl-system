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
        Schema::create('criteria_framework_items', function(Blueprint $t){
  $t->id();
  $t->unsignedBigInteger('framework_id');
  $t->unsignedBigInteger('criteria_id');
  $t->unsignedInteger('max_points'); // tổng điểm tiêu chí trong khung
  $t->unsignedInteger('sort_order')->default(0);
  $t->timestamps();
  $t->unique(['framework_id','criteria_id']);
});

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('criteria_framework_items');
    }
};
