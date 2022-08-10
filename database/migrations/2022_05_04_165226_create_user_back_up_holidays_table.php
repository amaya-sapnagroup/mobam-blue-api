<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUserBackUpHolidaysTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('user_back_up_holidays', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('user_id')->default(0);
            $table->float('holiday_left',10,2)->default(0.0);
            $table->date('date')->nullable();            
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('user_back_up_holidays');
    }
}
