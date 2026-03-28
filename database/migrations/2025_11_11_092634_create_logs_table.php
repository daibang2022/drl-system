<?php

// database/migrations/xxxx_xx_xx_xxxxxx_create_logs_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('logs', function (Blueprint $t) {
      $t->id();
      $t->unsignedBigInteger('user_id')->nullable();
      $t->string('action', 100);        // login, logout, ...
      $t->string('module', 100);        // auth, users, ...
      $t->text('description')->nullable();
      $t->string('ip_address', 45)->nullable();
      $t->text('user_agent')->nullable();
      $t->enum('status', ['success','failed'])->default('success');
      $t->timestamp('created_at')->useCurrent();
    });
  }
  public function down(): void { Schema::dropIfExists('logs'); }
};
