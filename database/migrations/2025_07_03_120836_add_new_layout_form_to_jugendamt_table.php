<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('jugendamt', function (Blueprint $table) {
            //
            $table->date('new_layout_from')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('jugendamt', function (Blueprint $table) {
            //
            $table->dropColumn('new_layout_from');
        });
    }
};
