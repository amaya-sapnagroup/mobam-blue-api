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
        Schema::create('case_month_judge', function (Blueprint $table) {
            $table->id();
            $table->integer('case_id')->default(0)->index();
            $table->string('month')->nullable();
            $table->string('judgement')->nullable();
            $table->integer('judgement_id')->default(0);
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
        Schema::dropIfExists('case_month_judge');
    }
};
