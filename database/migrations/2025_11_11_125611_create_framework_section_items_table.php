<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('framework_section_items')) {
            Schema::create('framework_section_items', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('section_id');
                $t->unsignedBigInteger('criteria_id');
                $t->unsignedInteger('max_points');
                $t->unsignedInteger('sort_order')->default(0);
                $t->unsignedInteger('unit_points')->nullable();
                $t->unsignedInteger('unit_limit')->nullable();
                $t->string('right_note', 255)->nullable();
                $t->timestamps();

                $t->index(['section_id','criteria_id']);
                $t->unique(['section_id','criteria_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('framework_section_items');
    }
};
