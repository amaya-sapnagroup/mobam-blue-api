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
        Schema::create('variables', function (Blueprint $table) {
            $table->increments('id')->index();
            $table->string('name')->default('');
            $table->tinyInteger('active')->default(0);
            $table->string('booking_acc_er', 20)->default('');
            $table->string('booking_acc_ar', 20)->default('');
            $table->tinyInteger('mod_check')->default(0);
            $table->timestamps();
            $table->bigInteger('created_by')->default(0);
            $table->bigInteger('updated_by')->default(0);
            $table->softDeletes();
            $table->bigInteger('deleted_by')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('variables');
    }
};
