<?php

// database/migrations/xxxx_xx_xx_xxxxxx_add_automation_columns_to_criteria_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::table('criteria', function(Blueprint $t){
      if (!Schema::hasColumn('criteria','requires_proof'))  $t->boolean('requires_proof')->default(0);
      if (!Schema::hasColumn('criteria','sort_order'))      $t->integer('sort_order')->default(0);
      if (!Schema::hasColumn('criteria','status'))          $t->enum('status',['active','inactive'])->default('active');
      if (!Schema::hasColumn('criteria','is_automatic'))    $t->boolean('is_automatic')->default(0);
      if (!Schema::hasColumn('criteria','auto_method'))     $t->enum('auto_method',['conduct_sum','conduct_count','formula','external'])->nullable();
      if (!Schema::hasColumn('criteria','auto_max_points')) $t->integer('auto_max_points')->default(0);
    });
  }
  public function down(): void {
    Schema::table('criteria', function(Blueprint $t){
      foreach (['requires_proof','sort_order','status','is_automatic','auto_method','auto_max_points'] as $col) {
        if (Schema::hasColumn('criteria',$col)) $t->dropColumn($col);
      }
    });
  }
};

