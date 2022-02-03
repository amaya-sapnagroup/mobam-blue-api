<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class UpdateUsersAddRoleTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        //
        Schema::table('users', function ($table){
            //$table->bigInteger('created_by')->default(0)->index();
            //$table->bigInteger('updated_by')->default(0)->index();
            $table->bigInteger('user_role')->default(0);
            $table->tinyInteger('mod_check')->default(0); 
           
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
