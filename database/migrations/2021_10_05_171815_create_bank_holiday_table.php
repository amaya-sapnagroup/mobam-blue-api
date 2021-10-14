<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateBankHolidayTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('bank_holiday', function (Blueprint $table) {
            $table->increments('id')->index();
            $table->string('event');
            $table->date('holiday')->nullable();
            $table->tinyInteger('half_day');
            $table->tinyInteger('yearly');
            $table->tinyInteger('status')->default(0)->comment('1-Active,0-Inactive,2-Deleted');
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
        Schema::dropIfExists('bank_holiday');
    }
}
