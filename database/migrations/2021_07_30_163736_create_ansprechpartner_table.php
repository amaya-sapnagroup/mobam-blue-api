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
            $table->string('category')->default('');
            $table->string('surname')->default('');
            $table->string('first_name')->default('');
            $table->string('direct_number')->default('');
            $table->string('mobile')->default('');
            $table->string('email')->default('');
            $table->string('fax')->default('');
            $table->tinyInteger('active')->default(0);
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
