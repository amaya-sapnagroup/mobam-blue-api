<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateJudgeMonthlyDataTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('judge_monthly_deta', function (Blueprint $table) {
            $table->increments('id')->index;
            $table->integer('user_id')->default(0);
            $table->date('date_from')->nullable();
            $table->integer('judge');
            $table->integer('judgeAsd');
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
        Schema::dropIfExists('judge_monthly_deta');
    }
}
