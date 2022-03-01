<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMonthlyKmJudgeTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('monthly_km_judge', function (Blueprint $table) {
            $table->id()->index;
            $table->integer('judg_id')->default(0)->index();
            $table->string('month')->nullable();
            $table->float('km')->nullable();
            $table->string('month_id')->nullable()->index();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('monthly_km_judge');
    }
}
