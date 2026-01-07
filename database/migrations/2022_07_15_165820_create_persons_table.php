<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::create('persons', function (Blueprint $table) {
            $table->increments('id')->index();
            $table->string('surname')->default('');
            $table->string('first_name')->default('');
            $table->tinyInteger('parents')->default(0);
            $table->string('organisation', 100)->nullable();
            $table->string('description')->nullable();
            $table->date('dob')->nullable();
            $table->string('address')->nullable();
            $table->string('postcode', 50)->nullable();
            $table->string('town', 50)->nullable();
            $table->string('telprivat', 50)->nullable();
            $table->string('teloffice', 50)->nullable();
            $table->string('mobile', 50)->nullable();
            $table->string('fax')->nullable();
            $table->string('email')->nullable();
            $table->text('comments')->nullable();
            $table->tinyInteger('mother')->default(0);
            $table->integer('case_id')->index()->default(0);
            $table->tinyInteger('status')->default(1)->comment('1:Active,2-Deleted');
            $table->bigInteger('created_by')->nullable();
            $table->bigInteger('updated_by')->nullable();
            $table->bigInteger('deleted_by')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('persons');
    }
};
