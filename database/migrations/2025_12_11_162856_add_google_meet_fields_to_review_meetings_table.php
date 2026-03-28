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
        Schema::table('review_meetings', function (Blueprint $table) {
            $table->string('google_meet_link', 500)->nullable()->after('note');
            $table->string('google_event_id', 255)->nullable()->after('google_meet_link');

            $table->index('google_event_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('review_meetings', function (Blueprint $table) {
            $table->dropIndex(['google_event_id']);
            $table->dropColumn(['google_meet_link', 'google_event_id']);
        });
    }
};
