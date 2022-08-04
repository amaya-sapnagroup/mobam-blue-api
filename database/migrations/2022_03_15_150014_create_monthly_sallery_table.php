<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMonthlySalleryTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('monthly_sallery', function (Blueprint $table) {
            $table->increments('id')->index;
            $table->bigInteger('user_id')->default(0)->index();
            $table->string('month')->default('');
            $table->string('sallery')->default('');
            $table->string('satz')->default('');
            $table->string('month_id')->index()->default('');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('monthly_sallery');
    }
}
