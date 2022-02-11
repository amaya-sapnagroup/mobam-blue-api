<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSalleryDataTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('sallery_data', function (Blueprint $table) {
            $table->increments('id')->index;
			$table->integer('user_id')->default(0)->index();
            $table->string('sallery');
            $table->date('date_from')->nullable()->index();
            $table->date('date_till')->nullable()->index();
			$table->integer('admin_id');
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
        Schema::dropIfExists('sallery_data');
    }
}
