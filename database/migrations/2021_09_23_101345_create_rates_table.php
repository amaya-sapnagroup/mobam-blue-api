<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRatesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('rates', function (Blueprint $table) {
            $table->increments('id')->index();
            $table->integer('main_id')->index();
            $table->date('valid_from')->nullable();
            $table->string('rate_val');
            $table->string('rate_val_alt')->nullable();
            $table->tinyInteger('rate_for')->comment('1:Judgement; 2:User; 3:kundens');
            $table->integer('modified_by');
            $table->integer('created_by');
            $table->date('valid_till')->nullable();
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
        Schema::dropIfExists('rates');
    }
}