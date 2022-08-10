<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSickreqFreieTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        
        Schema::create('sickday_req', function (Blueprint $table) {
            $table->increments('id')->index();
            $table->integer('user_id')->index()->default(0);
            $table->char('approved')->default(1);
            $table->date('from_date')->nullable();
            $table->date('to_date')->nullable();
            $table->tinyInteger('first_half')->default(0);
            $table->tinyInteger('last_half')->default(0);
            $table->float('total_days')->default(0.00);
            $table->integer('type')->default(0);
            $table->bigInteger('created_by')->default(0)->index();
            $table->date('created_on')->nullable()->comment('Not needed in Mobam 2.0');
            $table->bigInteger('modified_by')->default(0)->index()->comment('Not needed in Mobam 2.0');
            $table->date('modified_on')->nullable()->comment('Not needed in Mobam 2.0');
            $table->bigInteger('updated_by')->default(0)->index();
            $table->bigInteger('deleted_by')->default(0);
            $table->softDeletes();
            $table->tinyInteger('status')->default(1)->comment('1-Active,0-Inactive,2-Deleted');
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
        Schema::dropIfExists('sickday_req');
    }
}
