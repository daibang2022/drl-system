<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::dropIfExists('department_period_activations');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Không khôi phục lại bảng đã xóa
    }
};
