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
        Schema::create('review_meeting_targets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('meeting_id');
            $table->unsignedBigInteger('user_id');
            $table->enum('status', ['pending', 'scored', 'approved'])->default('pending');
            $table->decimal('final_score', 5, 2)->nullable();
            $table->decimal('adjusted_score', 5, 2)->nullable()->comment('Chi đoàn chỉnh tay');
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(['meeting_id', 'user_id'], 'unique_meeting_target');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('review_meeting_targets');
    }
};
