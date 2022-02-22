<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMonthlyCaseIgnorekunde extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('monthly_case_ignorekunde', function (Blueprint $table) {
            $table->id()->index;
            $table->bigInteger('case_id')->default(0)->index();
            $table->char('month',50)->nullable();
            $table->tinyInteger('ignore_kunde')->default(0);
            $table->char('month_id',10)->nullable()->index();
            
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('monthly_case_ignorekunde');
    }
}
