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
            $table->string('approved');
            $table->date('from_date')->nullable();
            $table->date('to_date')->nullable();
            $table->tinyInteger('first_half')->default(0);
            $table->tinyInteger('last_half')->default(0);
            $table->float('total_days');
            $table->integer('type')->default(0);
            $table->float('over_days')->default(0);
            $table->tinyInteger('met_leave_cal')->default(0);
            $table->tinyInteger('met_leave')->default(0);
            $table->softDeletes();
            $table->tinyInteger('status')->default(1)->comment('1-Active,0-Inactive,2-Deleted');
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
        Schema::dropIfExists('holiday_req');
    }
}
