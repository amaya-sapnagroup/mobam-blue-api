<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::create('role_module', function (Blueprint $table) {
            $table->increments('id')->index();
            $table->integer('user_role_id');
            $table->integer('module_id');
            $table->tinyInteger('read_perm');
            $table->tinyInteger('create_perm');
            $table->tinyInteger('delete_perm');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('role_module');
    }
};
