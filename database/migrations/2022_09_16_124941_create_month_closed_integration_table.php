<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMonthClosedIntegrationTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('month_closed_integration', function (Blueprint $table) {
            $table->id()->index;
            $table->string('month')->default('');
            $table->smallInteger('open_closed')->default(0);
            $table->string('judgement_id_val')->default('');
            $table->tinyInteger('month_locked')->default(0);
            $table->tinyInteger('pdf_generated')->default(0);
            $table->text('archiveId')->default('');
            $table->string('archive_name')->default('');
            $table->dateTime('dateTime')->nullable();
            $table->tinyInteger('pdf_generated_freelencer')->default(0);
            $table->string('archiveId_freelencer')->default('');
            $table->string('archive_name_freelencer')->default('');
            $table->dateTime('dateTime_freelencer')->nullable();
            $table->tinyInteger('team_meeting_closed')->default(0)->comment('0 -> Open, 1 -> Closed');
            $table->string('month_id')->nullable()->index()->default('');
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
        Schema::dropIfExists('month_closed_integration');
    }
}
