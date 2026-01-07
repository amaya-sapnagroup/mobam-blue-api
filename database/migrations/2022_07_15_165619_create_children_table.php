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
        Schema::create('children', function (Blueprint $table) {
            $table->increments('id')->index();
            $table->string('surname')->default('');
            $table->string('first_name')->default('');
            $table->date('dob')->nullable();
            $table->string('mobile')->nullable();
            $table->string('child_lives_with', 50)->nullable();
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
        Schema::dropIfExists('children');
    }
};
