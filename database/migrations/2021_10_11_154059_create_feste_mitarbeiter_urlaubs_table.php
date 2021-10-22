<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;



class CreateFesteMitarbeiterUrlaubsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('feste_mitarbeiter_urlaubs', function (Blueprint $table) {
            $table->increments('id')->index;
            $table->string('user_id');
            $table->date('from_date_show')->nullable();
            $table->date('to_date_show')->nullable();
            $table->tinyInteger('first_half');
            $table->tinyInteger('last_half');
           // $table->tinyInteger('active');
            $table->tinyInteger('active')->default(1)->comment('1-Active,0-Inactive,2-Deleted');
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
        Schema::dropIfExists('feste_mitarbeiter_urlaubs');
    }
}
