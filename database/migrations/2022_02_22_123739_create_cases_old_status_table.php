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
        Schema::create('cases_old_status', function (Blueprint $table) {
            $table->id()->index;
            $table->string('old_status_title');
            $table->tinyInteger('status')->default(1)->comment('1-Active,0-Inactive,2-Deleted');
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
        Schema::dropIfExists('cases_old_status');
    }
};
