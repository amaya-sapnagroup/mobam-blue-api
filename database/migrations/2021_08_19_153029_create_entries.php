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
            $table->increments('id')->index();
            $table->string('name')->nullable();
            $table->string('description')->nullable();
            $table->string('km')->nullable();
            $table->string('km_non')->nullable();
            $table->string('hours')->nullable();
            $table->string('hours_non')->nullable();
            $table->integer('entry_type')->nullable()->index();
            $table->integer('case_id')->nullable()->index();
            $table->date('date')->nullable();
            $table->string('sonstiges')->nullable();
            $table->tinyInteger('red_stage')->nullable();
            $table->tinyInteger('green_stage')->nullable();
            $table->string('drive')->nullable();
            $table->string('month_year')->nullable()->index();
            $table->date('bamberg_date')->nullable();
            $table->date('bamberg_from_date')->nullable();
            $table->date('bamberg_to_date')->nullable();
            $table->string('hrs_from')->nullable();
            $table->string('mins_from')->nullable();
            $table->string('hrs_to')->nullable();
            $table->string('mins_to')->nullable();
            $table->string('total_hours')->nullable();
            $table->string('total_hours_1')->nullable();
            $table->integer('user_id')->nullable()->index();
            $table->integer('entry_judge')->nullable();
            $table->string('mileage_allowance')->nullable();
            $table->string('reduced_km')->nullable();
            $table->tinyInteger('mod_check')->default(0);
            $table->tinyInteger('ort_option')->nullable();
            $table->string('ziel')->nullable();
            $table->tinyInteger('code_val')->nullable();
            $table->tinyInteger('erreicht')->nullable();
            $table->string('sonstiges_val')->nullable();
            $table->text('motivation')->nullable();
            $table->text('prognose')->nullable();
            $table->text('particular')->nullable();
            $table->tinyInteger('stunden_option')->nullable();
            $table->string('method_val')->nullable();
            $table->integer('method')->nullable();
            $table->tinyInteger('ziel_kein')->nullable();
            $table->tinyInteger('ziel_urla')->nullable();
            $table->tinyInteger('ort_uncheck')->nullable();
            $table->string('extra_hrs_desc')->nullable();
            $table->string('int_entry_user')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->bigInteger('created_by')->default(0)->index();
            $table->bigInteger('updated_by')->default(0)->index();
            $table->bigInteger('deleted_by')->default(0);
            $table->index(['case_id', 'month_year']);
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