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
        Schema::create('kug', function (Blueprint $table) {
            $table->id();
            $table->string('hours', 10)->nullable()->comment('hours of short time work');
            $table->date('date')->nullable();
            $table->string('month_year', 10)->default('');
            $table->bigInteger('user_id')->index()->default(0);
            $table->string('remarks')->default('');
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
        Schema::dropIfExists('kug');
    }
};
