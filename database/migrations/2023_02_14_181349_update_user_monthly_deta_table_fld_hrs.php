<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class UpdateUserMonthlyDetaTableFldHrs extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('user_monthly_deta', function (Blueprint $table) {
            $table->string('week_hours_user')->default('')->change();        
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('user_monthly_deta', function (Blueprint $table) {
            $table->string('week_hours_user')->change();
        });
    }
}
