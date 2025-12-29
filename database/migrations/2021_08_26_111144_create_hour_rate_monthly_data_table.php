<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateHourRateMonthlyDataTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('hour_rate_monthly_deta', function (Blueprint $table) {
            $table->increments('id')->index;
            $table->integer('user_id')->default(0)->index();
            $table->date('date_from')->nullable();
            $table->string('user_name');
            $table->decimal('hourly_rate', 10, 2);
            $table->integer('admin_id')->default(0)->index();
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
        Schema::dropIfExists('hour_rate_monthly_deta');
    }
}
