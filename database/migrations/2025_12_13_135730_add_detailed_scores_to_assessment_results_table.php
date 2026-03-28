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
        Schema::table('assessment_results', function (Blueprint $table) {
            $table->double('total_chi_doan_score')->nullable()->after('total_self_score');
            $table->double('total_lien_chi_score')->nullable()->after('total_chi_doan_score');
            $table->double('total_doan_truong_score')->nullable()->after('total_lien_chi_score');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assessment_results', function (Blueprint $table) {
            $table->dropColumn(['total_chi_doan_score', 'total_lien_chi_score', 'total_doan_truong_score']);
        });
    }
};
