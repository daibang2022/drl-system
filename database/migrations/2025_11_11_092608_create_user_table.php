<?php

// database/migrations/xxxx_xx_xx_xxxxxx_create_user_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('user', function (Blueprint $t) {
      $t->id();
      $t->string('username', 50)->unique();
      $t->string('password', 255);
      $t->string('student_code', 20)->nullable();
      $t->string('email', 100)->nullable();
      $t->string('full_name', 100);
      $t->enum('role', ['admin','user'])->default('user');
      $t->unsignedBigInteger('position_id')->nullable();
      $t->unsignedInteger('position_type_id');
      $t->unsignedBigInteger('department_id')->nullable();
      $t->unsignedBigInteger('branch_id')->nullable();
      $t->enum('status', ['active','inactive'])->default('active');
      $t->rememberToken(); // thêm để "remember me"
      $t->timestamps();
    });
  }
  public function down(): void { Schema::dropIfExists('user'); }
};
