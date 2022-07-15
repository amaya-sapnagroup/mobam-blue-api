<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAgentMonthlyDetaTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('agent_monthly_deta', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('user_id')->default(0)->index();
            $table->date('date_from')->nullable()->index();
            $table->integer('agentAsd')->default(0);
            $table->tinyInteger('show_invoice')->default(0);
            $table->integer('admin_id')->default(0);
            $table->timestamps();           
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('agent_monthly_deta');
    }
}
