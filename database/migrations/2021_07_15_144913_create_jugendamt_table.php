<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateJugendamtTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('jugendamt', function (Blueprint $table) {
			$table->increments('id')->index;
            $table->string('name')->unique()->index;
            $table->string('address')->nullable();
            $table->string('postcode')->nullable();
            $table->string('town')->nullable();
            $table->string('tel_office')->nullable();
            $table->string('fax');
            $table->string('comments');
            $table->string('satz');
            $table->string('km_judge');
            $table->unsignedBigInteger('customer_account');
            $table->string('name1')->unique()->index;
            $table->tinyInteger('mod_check');
            $table->tinyInteger('km_selecttick');
            $table->tinyInteger('active')->default(1);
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
        Schema::dropIfExists('jugendamt');
    }
}