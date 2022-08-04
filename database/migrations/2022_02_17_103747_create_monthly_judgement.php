<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMonthlyJudgement extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('monthly_judgement', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('judg_id')->default(0);
            $table->string('month')->default('');            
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
        Schema::dropIfExists('monthly_judgement');
    }
}
