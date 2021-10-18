<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateEntries extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        
        Schema::create('entries', function (Blueprint $table) {
            $table->increments('id')->index;
            $table->string('name');
            $table->string('description');
            $table->string('km');
            $table->string('km_non');
            $table->string('hours');
            $table->string('hours_non');
            $table->integer('entry_type');
            $table->integer('case_id');
            $table->date('date');
            $table->string('sonstiges');
            $table->tinyInteger('red_stage');
            $table->tinyInteger('green_stage');
            $table->string('drive');
            $table->string('month_year');
            $table->date('bamberg_date');
            $table->date('bamberg_from_date');
            $table->date('bamberg_to_date');
            $table->string('hrs_from');
            $table->string('mins_from');
            $table->string('hrs_to');
            $table->string('mins_to');
            $table->string('total_hours');
            $table->string('total_hours_1');
            $table->integer('user_id');
            $table->integer('entry_judge');
            $table->string('mileage_allowance');
            $table->string('reduced_km');
            $table->tinyInteger('mod_check');
            $table->tinyInteger('ort_option');
            $table->string('ziel');
            $table->tinyInteger('code_val');
            $table->tinyInteger('erreicht');
            $table->string('sonstiges_val');
            $table->string('motivation');
            $table->string('prognose');
            $table->string('particular');
            $table->tinyInteger('stunden_option');
            $table->string('method_val');
            $table->integer('method');
            $table->tinyInteger('ziel_kein');
            $table->tinyInteger('ziel_urla');
            $table->tinyInteger('ort_uncheck');
            $table->string('extra_hrs_desc');
            $table->string('int_entry_user');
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
        Schema::dropIfExists('entries');
    }
}
