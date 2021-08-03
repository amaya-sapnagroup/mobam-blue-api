<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUsersModulesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('users_modules', function (Blueprint $table) {
            $table->increments('id');
			
			$table->integer('user_id')->unsigned()->index();

			$table->integer('module_id')->unsigned()->index();

			$table->foreign('user_id')->references('id')->on('users')

				->onDelete('cascade');

			$table->foreign('module_id')->references('id')->on('modules')

				->onDelete('cascade');
				
				
			$table->enum('view_perm', ['Y', 'N'])->default('N');	
			$table->enum('save_perm', ['Y', 'N'])->default('N');	
			$table->enum('delete_perm', ['Y', 'N'])->default('N');	
					
			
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
        Schema::dropIfExists('users_modules');
    }
}
