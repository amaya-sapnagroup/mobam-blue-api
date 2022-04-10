<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMonthClosed extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('month_closed', function (Blueprint $table) {
            $table->id()->index;
            $table->string('month');
            $table->smallInteger('open_closed')->default(0);
            $table->string('judgement_id_val');
            $table->tinyInteger('month_locked');
            $table->tinyInteger('pdf_generated');
            $table->text('archiveId');
            $table->string('archive_name');
            $table->dateTime('dateTime')->nullable();
            $table->tinyInteger('pdf_generated_freelencer');
            $table->string('archiveId_freelencer');
            $table->string('archive_name_freelencer');
            $table->dateTime('dateTime_freelencer')->nullable();
            $table->tinyInteger('team_meeting_closed');
            $table->string('month_id')->nullable()->index();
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
        Schema::dropIfExists('month_closed');
    }
}
