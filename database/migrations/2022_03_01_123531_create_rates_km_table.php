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
            $table->integer('modified_by')->default(0);
            $table->integer('created_by')->default(0);
            $table->date('created_date')->nullable()->comment('Used in old system. Not needed in Mobam 2.0');
            $table->date('modified_date')->nullable()->comment('Used in old system. Not needed in Mobam 2.0');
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
