<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCaseMonthlyDataTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('case_monthly_data', function (Blueprint $table) {
            $table->increments('id')->index;
            $table->integer('case_id');
            $table->string('month_hours_user');
            $table->date('date_from')->nullable();
            $table->date('date_till')->nullable();
            $table->string('case_studen');
            $table->tinyInteger('for_task');
            $table->integer('admin_id');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('case_monthly_data');
    }
}
