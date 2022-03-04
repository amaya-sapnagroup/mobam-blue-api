<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUserNonBillableKmTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('user_non_billable_km', function (Blueprint $table) {
            $table->increments('id')->index;
			$table->integer('user_id')->default(0)->index();
            $table->string('unb_km');
            $table->date('unb_date_from')->nullable()->index();
            $table->date('unb_date_till')->nullable()->index();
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
        Schema::dropIfExists('user_non_billable_km');
    }
}