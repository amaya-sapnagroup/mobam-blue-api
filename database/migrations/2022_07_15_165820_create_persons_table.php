<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePersonsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('persons', function (Blueprint $table) {
            $table->increments('id')->index();
            $table->string('surname');
            $table->string('first_name');
            $table->tinyInteger('parents')->default(0);
            $table->string('organisation',100)->nullable();
            $table->string('description')->nullable();
            $table->date('dob');
            $table->string('address');
            $table->string('postcode',5);
            $table->string('town',50)->nullable();
            $table->string('telprivat',50)->nullable();
            $table->string('teloffice',50)->nullable();
            $table->string('mobile',50)->nullable();
            $table->string('fax')->nullable();
            $table->string('email')->nullable();
            $table->text('comments');
            $table->tinyInteger('mother')->default(0);
            $table->integer('case_id')->index();
            $table->bigInteger('created_by')->nullable();
			$table->bigInteger('updated_by')->nullable();
            $table->bigInteger('deleted_by')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('persons');
    }
}
