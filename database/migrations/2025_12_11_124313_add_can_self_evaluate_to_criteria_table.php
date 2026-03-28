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
        Schema::table('criteria', function (Blueprint $table) {
            if (!Schema::hasColumn('criteria', 'can_self_evaluate')) {
                $table->boolean('can_self_evaluate')->default(true)->after('requires_proof');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('criteria', function (Blueprint $table) {
            if (Schema::hasColumn('criteria', 'can_self_evaluate')) {
                $table->dropColumn('can_self_evaluate');
            }
        });
    }
};
