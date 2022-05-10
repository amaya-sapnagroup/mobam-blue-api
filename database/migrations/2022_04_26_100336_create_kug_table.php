<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateKugTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('kug', function (Blueprint $table) {
            $table->id();
            $table->string('hours',10)->nullable();
            $table->date('date');
            $table->string('month_year',10);
            $table->bigInteger('user_id')->index();
            $table->string('remarks');
            $table->index(['user_id', 'month_year']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('kug');
    }
}
