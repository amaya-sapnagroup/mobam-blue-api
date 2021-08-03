<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateStammdatenTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('stammdaten', function (Blueprint $table) {
            $table->increments('id')->index;
            $table->unsignedBigInteger('case_ref_id');
            $table->string('case_name');
            $table->string('address');
            $table->string('plz');
            $table->string('postcode');
            $table->string('km_entry');
            $table->enum('show_in_km_entry',array(1, 0));
            $table->string('rech_status');
            $table->unsignedBigInteger('variable_id')->index();
            $table->unsignedBigInteger('km');
            $table->unsignedBigInteger('km_non');
            $table->string('hours');
            $table->unsignedBigInteger('hours_non');
            $table->date('start_date')->nullable();
            $table->date('begin_date')->nullable();
            $table->string('accepted_till');
            $table->date('stopped_date')->nullable();
            $table->string('jugendamt_id');
            $table->string('asd');
            $table->unsignedBigInteger('social_worker_id')->index();
            $table->unsignedBigInteger('co_worker_id')->index();
            $table->unsignedBigInteger('co_worker_id2');
            $table->unsignedBigInteger('admin_id');
            $table->string('status');
            $table->string('eingestellt_status');
            $table->string('sachkosten');
            $table->tinyInteger('studen1');
            $table->tinyInteger('studen2');
            $table->tinyInteger('studen3');
            $table->date('advice1')->nullable();
            $table->date('advice2')->nullable();
            $table->date('advice3')->nullable();
            $table->string('advice1_name');
            $table->string('advice2_name');
            $table->string('advice3_name');
            $table->tinyInteger('km_hide');
            $table->tinyInteger('accepted_hide');
            $table->tinyInteger('stopped_hide');
            $table->tinyInteger('co_worker_hide');
            $table->tinyInteger('co_worker2_hide');
            $table->tinyInteger('sachkosten_hide');
            $table->tinyInteger('advice1_hide');
            $table->tinyInteger('advice2_hide');
            $table->tinyInteger('advice3_hide');
            $table->string('sonstiges_note');
            $table->string('case_handgeld');
            $table->tinyInteger('km_charge');
            $table->tinyInteger('show_in_km_charge');
            $table->string('km_entry_non');
            $table->string('letzter');
            $table->string('nachster');
            $table->tinyInteger('check_bew');
            $table->tinyInteger('stand_der');
            $table->tinyInteger('ignore_kunde');
            $table->tinyInteger('mod_check');
            $table->tinyInteger('apply_alternate_rates');
            $table->string('stundensatz');
            $table->tinyInteger('invoice_show_start_date');
            $table->date('approval_until_date')->nullable();;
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
        Schema::dropIfExists('stammdaten');
    }
}
