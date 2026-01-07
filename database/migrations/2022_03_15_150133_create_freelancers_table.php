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
        Schema::create('freelancers', function (Blueprint $table) {
            $table->increments('id')->index;
            $table->string('name')->nullable();
            $table->string('description')->nullable();
            $table->string('km')->nullable();
            $table->string('km_non')->nullable();
            $table->string('hours')->nullable();
            $table->string('hours_non')->nullable();
            $table->integer('entry_type')->nullable()->index();
            $table->bigInteger('case_id')->nullable()->index();
            $table->date('date')->nullable();
            $table->string('sonstiges')->nullable();
            $table->tinyInteger('red_stage')->nullable();
            $table->string('drive')->nullable();
            $table->string('month_year')->nullable()->index();
            $table->bigInteger('user_id')->nullable()->index();
            $table->tinyInteger('status')->default(1)->comment('1:Active,2-Deleted');
            $table->bigInteger('created_by')->nullable();
            $table->bigInteger('updated_by')->nullable();
            $table->bigInteger('deleted_by')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['user_id', 'month_year']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('freelancers');
    }
};
