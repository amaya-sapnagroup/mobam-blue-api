<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateBankHolidayTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('bank_holiday', function (Blueprint $table) {
            $table->increments('id')->index();
            $table->date('holiday')->nullable();
            $table->string('event')->default('');           
            $table->tinyInteger('yearly')->default(0);
            $table->tinyInteger('half_day')->default(0);            
            $table->tinyInteger('status')->default(1)->comment('1-Active,0-Inactive,2-Deleted');
            $table->timestamps();
			$table->softDeletes();
            $table->bigInteger('created_by')->default(0)->index();
            $table->bigInteger('updated_by')->default(0)->index();
            $table->bigInteger('deleted_by')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('bank_holiday');
    }
}
