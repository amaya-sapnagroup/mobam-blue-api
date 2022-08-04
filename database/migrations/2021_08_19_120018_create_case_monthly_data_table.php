<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCaseMonthlyDataTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('case_monthly_deta', function (Blueprint $table) {
            $table->increments('id')->index;
            $table->integer('user_id')->default(0)->index();
            $table->string('month_hours_user')->default('');
            $table->date('date_from')->nullable();
            $table->date('date_till')->nullable();
            $table->string('case_studen')->default('');
            $table->tinyInteger('for_task')->default(0);
            $table->integer('admin_id')->default(0)->index();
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
        Schema::dropIfExists('case_monthly_deta');
    }
}
