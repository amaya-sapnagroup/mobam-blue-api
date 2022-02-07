<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAnsprechpartnerTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('ansprechpartner', function (Blueprint $table) {
            $table->increments('id')->index;
            $table->integer('jugendamt_id')->default(0)->index;
            $table->string('category')->default(0);
            $table->string('surname');
            $table->string('first_name');
            $table->string('direct_number');
            $table->string('mobile');
            $table->string('email');
            $table->string('fax');
            $table->tinyInteger('active');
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
        Schema::dropIfExists('ansprechpartner');
    }
}
