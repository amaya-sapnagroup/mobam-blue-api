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
            $table->unsignedBigInteger('case_ref_id')->default(0);
            $table->string('case_name')->nullable();
            $table->string('company')->nullable();
            $table->string('address')->nullable();
            $table->string('plz')->nullable();
            $table->char('postcode',50)->nullable();
            $table->string('km_entry')->nullable();
            $table->tinyInteger('show_in_km_entry')->default(0);
            $table->string('tel_privat')->nullable();
            $table->string('tel_office')->nullable();
            $table->string('mobile')->nullable();
            $table->string('fax')->nullable();
            $table->string('email')->nullable();
            $table->string('rech_status')->nullable();
            $table->unsignedBigInteger('variable_id')->default(0)->index();
            $table->unsignedBigInteger('km')->default(0);
            $table->unsignedBigInteger('km_non')->default(0);
            $table->string('hours')->nullable();
            $table->unsignedBigInteger('hours_non')->default(0);
            $table->date('start_date')->nullable();
            $table->date('begin_date')->nullable();
            $table->string('accepted_till')->nullable();
            $table->date('stopped_date')->nullable();
            $table->string('jugendamt_id')->nullable()->index();
            $table->string('asd')->nullable()->index();
            $table->unsignedBigInteger('social_worker_id')->default(0)->index();
            $table->unsignedBigInteger('co_worker_id')->default(0)->index();
            $table->unsignedBigInteger('co_worker_id2')->default(0);            
            $table->unsignedBigInteger('admin_id')->default(0)->index();            
            $table->string('status')->default('')->comment('Old system field. Not used in Mobam 2.0');            
            $table->string('eingestellt_status')->default('')->comment('Old system field. Not used in Mobam 2.0');
            $table->string('sachkosten')->nullable();
            $table->tinyInteger('studen1')->default(0);
            $table->tinyInteger('studen2')->default(0);
            $table->tinyInteger('studen3')->default(0);
            $table->date('advice1')->nullable();
            $table->date('advice2')->nullable();
            $table->date('advice3')->nullable();
            $table->string('advice1_name')->nullable();
            $table->string('advice2_name')->nullable();
            $table->string('advice3_name')->nullable();
            $table->tinyInteger('km_hide')->default(0);
            $table->tinyInteger('accepted_hide')->default(0);
            $table->tinyInteger('stopped_hide')->default(0);
            $table->tinyInteger('co_worker_hide')->default(0);
            $table->tinyInteger('co_worker2_hide')->default(0);
            $table->tinyInteger('sachkosten_hide')->default(0);
            $table->tinyInteger('advice1_hide')->default(0);
            $table->tinyInteger('advice2_hide')->default(0);
            $table->tinyInteger('advice3_hide')->default(0);
            $table->string('sonstiges_note')->nullable();
            $table->string('case_handgeld')->nullable();
            $table->tinyInteger('km_charge')->default(0);
            $table->tinyInteger('show_in_km_charge')->default(0);
            $table->string('km_entry_non')->nullable();
            $table->string('letzter')->nullable();
            $table->string('nachster')->nullable();
            $table->tinyInteger('check_bew')->default(0);
            $table->tinyInteger('stand_der')->default(0);
            $table->tinyInteger('ignore_kunde')->default(0);
            $table->tinyInteger('mod_check')->default(0);
            $table->tinyInteger('apply_alternate_rates')->default(0);
            $table->string('stundensatz')->nullable();
            $table->tinyInteger('invoice_show_start_date')->default(0);
            $table->string('mab_text')->nullable();
            $table->string('user_id_text')->nullable();
            $table->date('approval_until_date')->nullable();
            $table->unsignedBigInteger('co_worker_id3')->default(0); 
            $table->tinyInteger('old_status')->default(0)->comment('Used in Mobam 2.0. To store the ID of status field. FK from cases_old_status tbl');
            $table->tinyInteger('active')->default(1);
            $table->tinyInteger('eingestellt_status_2')->default(0)->comment('Used in Mobam 2.0. FK from cases_eingestellt_status tbl');
            $table->softDeletes();
            $table->bigInteger('created_by')->default(0)->index();
            $table->bigInteger('updated_by')->default(0)->index();
            $table->bigInteger('deleted_by')->default(0);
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