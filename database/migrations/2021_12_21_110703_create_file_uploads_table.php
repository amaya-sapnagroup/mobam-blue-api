<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateFileUploadsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('file_uploads', function (Blueprint $table) {
            $table->id();
            $table->uuid('file_hash_id')->index();
            $table->char('src_table',100)->index();
            $table->bigInteger('src_id')->index();
            $table->char('upload_type',100);
            $table->char('dir_path',255);
            $table->char('filename',255);
            $table->string('file_type',255);
            $table->integer('file_size');
            $table->integer('width')->nullable();
            $table->integer('height')->nullable();
            $table->text('alt_text')->nullable();
            $table->text('caption')->nullable();
            $table->integer('order_no');
            $table->tinyInteger('slot_no');
            $table->char('module_name',255);            
            $table->tinyInteger('status')->comment('1:Active,2-Deleted');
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
        Schema::dropIfExists('file_uploads');
    }
}
