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
        Schema::create('review_meeting_scores', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('meeting_id');
            $table->unsignedBigInteger('criterion_id');
            $table->unsignedBigInteger('scorer_id')->comment('Người chấm');
            $table->unsignedBigInteger('target_id')->comment('Người được chấm');
            $table->decimal('score', 5, 2);
            $table->text('comment')->nullable();
            $table->timestamps();

            $table->unique(['meeting_id', 'criterion_id', 'scorer_id', 'target_id'], 'unique_score');
            $table->index(['meeting_id', 'target_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('review_meeting_scores');
    }
};
