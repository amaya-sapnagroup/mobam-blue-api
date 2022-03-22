<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateHandgeldMeterTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('handgeld_meter', function (Blueprint $table) {
            $table->id();
            $table->integer('case_id')->default(0)->index();
            $table->string('month_year')->nullable();
            $table->string('money')->nullable();
            $table->string('month')->nullable();
            $table->string('month_id')->nullable()->index();
            
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('handgeld_meter');
    }
}
