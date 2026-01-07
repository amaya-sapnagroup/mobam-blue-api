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
        Schema::create('monthy_judge_kmselect', function (Blueprint $table) {
            $table->id();
            $table->integer('judgeId')->default(0)->index();
            $table->string('month')->nullable();
            $table->string('month_id')->nullable()->index();
            $table->tinyInteger('kmselect')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('monthy_judge_kmselect');
    }
};
