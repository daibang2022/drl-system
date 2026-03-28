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
        // Drop old meeting system tables
        Schema::dropIfExists('criteria_votes');
        Schema::dropIfExists('meeting_votes');
        Schema::dropIfExists('meeting_items');
        Schema::dropIfExists('meetings');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Cannot reverse - data will be lost
        // If you need to restore, use database backup
    }
};
