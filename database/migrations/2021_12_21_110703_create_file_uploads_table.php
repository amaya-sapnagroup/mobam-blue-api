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
            $table->char('file_type',30);
            $table->integer('file_size');
            $table->integer('width')->nullable();
            $table->integer('height')->nullable();
            $table->text('alt_text')->nullable();
            $table->text('caption')->nullable();
            $table->integer('order_no')->nullable();
            $table->tinyInteger('slot_no');
            $table->char('module_name',255);            
            $table->tinyInteger('status')->comment('1:Active, 0-Inactive, 2-Deleted');
            $table->tinyInteger('imported')->default(0)->comment('0-Not imported, 1-Imported, 2-Set for import,3- Running');
            $table->timestamp('import_started_at')->nullable();
            $table->timestamp('import_ended_at')->nullable();
            $table->bigInteger('last_row_imported')->nullable();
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
