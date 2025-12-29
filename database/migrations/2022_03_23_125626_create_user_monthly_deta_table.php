<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUserMonthlyDetaTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('user_monthly_deta', function (Blueprint $table) {
            $table->increments('id')->index;
            $table->integer('user_id')->default(0)->index();
            $table->string('week_hours_user');
            $table->string('year_holiday_user')->default(0.00);
            $table->date('date_till')->nullable();
            $table->tinyInteger('for_task');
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
        Schema::dropIfExists('user_monthly_deta');
    }
}
