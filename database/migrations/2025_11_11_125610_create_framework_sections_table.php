<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('framework_sections')) {
            Schema::create('framework_sections', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('framework_id');
                $t->string('code', 20);
                $t->string('title', 255);
                $t->unsignedInteger('max_points')->default(0);
                $t->boolean('is_negative')->default(false);
                $t->unsignedBigInteger('parent_id')->nullable();
                $t->unsignedInteger('sort_order')->default(0);
                $t->timestamps();

                $t->index(['framework_id','parent_id']);
                $t->unique(['framework_id','code']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('framework_sections');
    }
};
