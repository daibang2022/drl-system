<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('assessment_result_confirmations', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('result_id');
            $t->unsignedBigInteger('assessment_period_id');
            $t->unsignedBigInteger('user_id');

            $t->enum('choice', ['agree', 'disagree']);
            $t->text('note')->nullable();
            $t->timestamp('confirmed_at')->nullable();
            $t->string('confirm_ip', 45)->nullable();
            $t->text('confirm_user_agent')->nullable();

            $t->timestamps();

            // ĐẶT TÊN NGẮN CHO INDEX/UNIQUE
            $t->unique(['result_id', 'user_id'], 'arc_ru_uq');
            $t->index(['assessment_period_id', 'user_id'], 'arc_pu_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_result_confirmations');
    }
};
