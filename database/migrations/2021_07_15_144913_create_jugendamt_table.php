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
        Schema::create('jugendamt', function (Blueprint $table) {
            $table->increments('id')->index;
            $table->string('name')->unique()->index;
            $table->string('address')->nullable();
            $table->string('postcode')->nullable();
            $table->string('town')->nullable();
            $table->string('tel_office')->nullable();
            $table->string('fax')->nullable();
            $table->string('comments')->nullable();
            $table->string('satz')->nullable();
            $table->string('km_judge')->nullable();
            $table->unsignedBigInteger('customer_account')->default(0);
            $table->string('name1')->nullable()->index;
            $table->tinyInteger('mod_check')->default(0);
            $table->tinyInteger('km_selecttick')->default(0);
            $table->tinyInteger('active')->default(1);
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
        Schema::dropIfExists('jugendamt');
    }
};
