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
        Schema::create('invoice_number_freelancer', function (Blueprint $table) {
            $table->id();
            $table->string('month')->nullable()->index(); // Full month, e.g., 01
             $table->year('year'); // Full year, e.g., 2025
            $table->bigInteger('user_id')->comment("FK users table");
            $table->string('user_name')->default('');
            $table->string('case_name')->default('');
            $table->bigInteger('case_id')->comment("FK stammdaten table")->index();
            $table->string('invoice_number')->unique();
            $table->string('invoice_rate')->nullable();  
            $table->decimal('invoice_amount', 10, 3)->default('0.0');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoice_number_freelancer');
    }
};
