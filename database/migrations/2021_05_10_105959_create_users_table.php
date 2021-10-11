<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUsersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('users', function (Blueprint $table) {
            $table->increments('id')->index();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('email')->unique()->index();
            $table->string('password');
            $table->rememberToken();
            $table->tinyInteger('status')->default(0)->comment("1:Active,0:Inactive,2-Deleted");
			$table->enum('status', array(1, 0));
			$table->tinyInteger('case_accompany');
            $table->tinyInteger('user_type')->comment("1:Mitarbeiter,2:Administrator,3-GF");
			//$table->softDeletes('deleted_by');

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
        Schema::dropIfExists('users');
    }
}
