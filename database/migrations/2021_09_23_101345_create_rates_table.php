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
        Schema::create('rates', function (Blueprint $table) {
            $table->increments('id')->index();
            $table->integer('main_id')->index();
            $table->date('valid_from')->nullable();
            $table->string('rate_val')->default('');
            $table->string('rate_val_alt')->nullable();
            $table->tinyInteger('rate_for')->comment('1:Judgement; 2:User; 3:kundens');
            $table->integer('modified_by')->default(0);
            $table->date('created_date')->nullable()->comment('Used in old system. Not needed in Mobam 2.0');
            $table->integer('created_by')->default(0);
            $table->date('modified_date')->nullable()->comment('Used in old system. Not needed in Mobam 2.0');
            $table->date('valid_till')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('rates');
    }
};
