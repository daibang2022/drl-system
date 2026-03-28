<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('criteria_frameworks', 'code')) {
            Schema::table('criteria_frameworks', function (Blueprint $table) {
                $table->string('code', 64)->nullable()->after('name');
                $table->index('code');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('criteria_frameworks', 'code')) {
            Schema::table('criteria_frameworks', function (Blueprint $table) {
                $table->dropIndex(['code']);
                $table->dropColumn('code');
            });
        }
    }
};
