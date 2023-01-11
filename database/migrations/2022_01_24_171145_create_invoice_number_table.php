<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateInvoiceNumberTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('invoice_number', function (Blueprint $table) {
            $table->id();
            $table->string('month_year')->default('');
            $table->string('month_year_num')->nullable()->index();
            $table->string('case_name')->default('');
            $table->bigInteger('case_id')->comment("FK stammdaten table")->index();
            $table->bigInteger('invoice')->default(0)->index();
            $table->tinyInteger('type')->default(0);
            $table->bigInteger('invoice_judge')->comment("FK jugendamt table");
            $table->decimal('invoice_amount', 10, 3)->default('0.0');
            $table->tinyInteger('payment_status')->default(0);
            $table->dateTime('payment_date')->nullable();         
            $table->string('paid_amount')->nullable(); 
            $table->string('invoice_rate')->nullable();        
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('invoice_number');
    }
}
