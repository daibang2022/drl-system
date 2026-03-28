<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDepartmentPeriodActivationTable extends Migration
{
    public function up()
    {
        Schema::create('department_period_activation', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('assessment_period_id');
            $table->unsignedBigInteger('department_id');
            $table->boolean('is_active')->default(false); // Trạng thái kích hoạt kỳ đánh giá
            $table->timestamps();

            $table->foreign('assessment_period_id')->references('id')->on('assessment_periods')->onDelete('cascade');
            $table->foreign('department_id')->references('id')->on('departments')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('department_period_activation');
    }
}
