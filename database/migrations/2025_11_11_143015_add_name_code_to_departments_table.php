<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::table('departments', function (Blueprint $t) {
      if (!Schema::hasColumn('departments','name')) {
        $t->string('name', 100)->after('id');
      }
      if (!Schema::hasColumn('departments','code')) {
        $t->string('code', 50)->nullable()->after('name');
      }
    });
  }
  public function down(): void {
    Schema::table('departments', function (Blueprint $t) {
      if (Schema::hasColumn('departments','code')) $t->dropColumn('code');
      if (Schema::hasColumn('departments','name')) $t->dropColumn('name');
    });
  }
};

