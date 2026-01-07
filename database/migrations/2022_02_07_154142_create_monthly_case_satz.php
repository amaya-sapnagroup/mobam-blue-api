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
        Schema::create('monthly_case_satz', function (Blueprint $table) {
            $table->id()->index;
            $table->integer('case_id')->default(0)->index();
            $table->string('month')->nullable();
            $table->float('stundensatz')->nullable();
            $table->string('month_id')->nullable()->index();

        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('monthly_case_satz');
    }
};
