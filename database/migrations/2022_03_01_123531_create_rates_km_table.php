<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRatesKmTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('rates_km', function (Blueprint $table) {
            $table->increments('id')->index();
            $table->integer('main_id')->index();
            $table->date('valid_from')->nullable();
            $table->string('rate_val');                        
            $table->tinyInteger('rate_for')->comment('1:Judgement; 2:Users');
            $table->integer('modified_by');
            $table->integer('created_by');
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
        Schema::dropIfExists('rates_km');
    }
}
