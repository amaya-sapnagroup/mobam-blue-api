<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateHolidayReqTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('holiday_req', function (Blueprint $table) {
            $table->id()->index;
            $table->integer('user_id')->index();
            $table->string('approved')->default(1);
            $table->date('from_date')->nullable();
            $table->date('to_date')->nullable();
            $table->tinyInteger('first_half')->default(0);
            $table->tinyInteger('last_half')->default(0);
            $table->float('total_days')->default(0.00);
            $table->integer('type')->default(0);
            $table->float('over_days')->nullable();
            $table->tinyInteger('met_leave_cal')->nullable();
            $table->tinyInteger('met_leave')->nullable();
            $table->bigInteger('created_by')->default(0)->index();
            $table->date('created_on')->nullable()->comment('Not needed in Mobam 2.0');
            $table->bigInteger('modified_by')->default(0)->index()->comment('Not needed in Mobam 2.0');
            $table->date('modified_on')->nullable()->comment('Not needed in Mobam 2.0');
            $table->softDeletes();
            $table->tinyInteger('status')->default(1)->comment('1-Active,0-Inactive,2-Deleted');            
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
        Schema::dropIfExists('holiday_req');
    }
}
