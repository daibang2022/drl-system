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
        Schema::table('criteria_framework_items', function (Blueprint $table) {
            $table->decimal('gpa_min', 3, 2)->nullable()->after('max_points')->comment('GPA tối thiểu (ví dụ: 3.6)');
            $table->decimal('gpa_max', 3, 2)->nullable()->after('gpa_min')->comment('GPA tối đa (exclusive, ví dụ: 4.0)');
            $table->string('gpa_condition_text', 100)->nullable()->after('gpa_max')->comment('Text hiển thị (ví dụ: GPA ≥ 3.6)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('criteria_framework_items', function (Blueprint $table) {
            $table->dropColumn(['gpa_min', 'gpa_max', 'gpa_condition_text']);
        });
    }
};
