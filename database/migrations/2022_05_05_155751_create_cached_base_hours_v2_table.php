<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCachedBaseHoursV2Table extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('cached_base_hours_v2', function (Blueprint $table) {
            $table->id();
            $table->char('month_year',10);
            $table->bigInteger('user_id')->index();
            $table->bigInteger('judge_id')->index();
            $table->char('base_hours',100);
            $table->char('base_hours_type',15);   
            $table->tinyInteger('mod_check')->default(0);         
            $table->timestamps();
            $table->index(['month_year', 'user_id' , 'judge_id']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('cached_base_hours_v2');
    }
}
