<?php

// database/migrations/xxxx_xx_xx_xxxxxx_create_criteria_frameworks_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void
{
    if (Schema::hasTable('criteria_frameworks')) return;

    Schema::create('criteria_frameworks', function (Blueprint $t) {
        $t->id();
        $t->string('name', 255);
        $t->string('description', 500)->nullable();
        $t->unsignedInteger('total_score')->default(100);
        $t->string('academic_year', 20)->nullable();
        $t->unsignedTinyInteger('semester')->nullable();
        $t->enum('status', ['draft','active','archived'])->default('draft');
        $t->timestamps();
    });
}
public function down(): void
{
    // no-op
}

};

