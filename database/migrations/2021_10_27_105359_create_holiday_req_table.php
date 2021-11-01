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
            $table->integer('user_id');
            $table->string('approved');
            $table->date('from_date');
            $table->date('to_date');
            $table->tinyInteger('first_half');
            $table->tinyInteger('last_half');
            $table->float('total_days');
            $table->integer('type');
            $table->float('over_days');
            $table->tinyInteger('met_leave_cal');
            $table->tinyInteger('met_leave');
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
