<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateFreelancersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('freelancers', function (Blueprint $table) {
            $table->increments('id')->index;
            $table->string('name')->nullable();
            $table->string('description')->nullable();
            $table->string('km')->nullable();
            $table->string('km_non')->nullable();
            $table->string('hours')->nullable();
            $table->string('hours_non')->nullable();
            $table->integer('entry_type')->nullable()->index();
            $table->bigInteger('case_id')->nullable()->index();
            $table->date('date');
            $table->string('sonstiges')->nullable();
            $table->tinyInteger('red_stage')->nullable();
            $table->string('drive');
            $table->string('month_year')->nullable()->index();
            $table->bigInteger('user_id')->nullable()->index();
            $table->timestamps();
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
        Schema::dropIfExists('freelancers');
    }
}
