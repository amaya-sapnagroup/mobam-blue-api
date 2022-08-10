<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class UpdateModulesAddIconTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
         //
         Schema::table('modules', function ($table){
            $table->string('module_icon')->default('');
            $table->bigInteger('parent_module_id')->default(0);
            $table->string('apipath')->nullable();
            $table->integer('order_no')->default(0);
            $table->tinyInteger('status')->default(1)->comment("1:Active,0:Inactive,2-Deleted");    
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        //
    }
}
