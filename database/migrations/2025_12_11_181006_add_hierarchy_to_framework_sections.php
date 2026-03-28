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
        Schema::table('framework_sections', function (Blueprint $table) {
            $table->tinyInteger('level')->default(1)->after('parent_id')->comment('1=Main, 2=Sub-section');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('framework_sections', function (Blueprint $table) {
            $table->dropColumn('level');
        });
    }
};
