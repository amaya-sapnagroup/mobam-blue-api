<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMonthlyCaseKm extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('monthly_case_km', function (Blueprint $table) {
            $table->id()->index;
            $table->integer('case_id')->default(0)->index();
            $table->string('month')->nullable();
            $table->string('km_entry')->nullable();
            $table->tinyInteger('show_in_km_entry')->nullable();
            $table->string('km_charge')->nullable();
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
        Schema::dropIfExists('monthly_case_km');
    }
}
