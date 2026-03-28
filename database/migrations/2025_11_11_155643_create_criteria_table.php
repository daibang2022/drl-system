<?php

// database/migrations/xxxx_xx_xx_xxxxxx_create_criteria_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Nếu bảng đã tồn tại thì bỏ qua (tránh lỗi 1050)
        if (Schema::hasTable('criteria')) {
            return;
        }

        Schema::create('criteria', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->string('name', 500);
            $t->string('category', 10)->nullable();
            $t->boolean('requires_proof')->default(false);
            $t->boolean('is_automatic')->default(false);
            $t->string('auto_method', 50)->nullable();
            $t->json('auto_config')->nullable();
            $t->unsignedInteger('auto_max_points')->nullable();
            $t->unsignedInteger('sort_order')->default(0);
            $t->enum('status', ['active','inactive'])->default('active');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('criteria');
    }
};
