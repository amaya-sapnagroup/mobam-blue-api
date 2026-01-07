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
        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('first_name')->default('');
            $table->string('last_name')->default('');
            $table->string('email')->index()->default('');
            $table->string('password')->default('');
            $table->datetime('passwordSetDate')->nullable();
            $table->rememberToken();
            $table->tinyInteger('status')->default(0)->comment('1:Active,0:Inactive,2-Deleted');
            $table->tinyInteger('case_accompany')->default(0);
            $table->tinyInteger('user_type')->default(0)->comment('1:Administrator, 2:Mitarbeiter');
            $table->tinyInteger('login_attempts')->default(0);
            $table->enum('locked', ['N', 'Y'])->default('N');
            $table->datetime('locked_datetime')->nullable();
            $table->enum('pwd_set', ['N', 'Y'])->default('N');
            $table->string('address')->nullable();
            $table->string('postcode')->nullable();
            $table->string('town')->nullable();
            $table->string('tel_private')->nullable();
            $table->string('tel_office')->nullable();
            $table->string('mobile')->nullable();
            $table->string('fax')->nullable();
            $table->string('sallery')->nullable();
            $table->enum('gender', ['0', '1'])->default(0);
            $table->string('satz')->nullable();
            $table->string('satz_team')->nullable();
            $table->integer('vendor_account')->default(0);
            $table->enum('week_days', ['0', '1'])->default(0);
            $table->date('user_unter_date_show')->nullable();
            $table->tinyInteger('unterstunden_check')->default(0);
            $table->bigInteger('created_by')->nullable();
            $table->bigInteger('updated_by')->nullable();
            $table->string('week_hours')->nullable();
            $table->string('user_start_holiday')->nullable();
            $table->date('user_start_date_show')->nullable();
            $table->string('bic')->default('');
            $table->string('iban')->default('');
            $table->tinyInteger('orange_login_type')->default(0);
            $table->tinyInteger('fester')->default(0);
            $table->integer('year_holiday')->default(0);
            $table->smallInteger('no_mis')->default(0);
            $table->smallInteger('send_no_emails')->default(0);
            $table->bigInteger('deleted_by')->default(0);
            $table->tinyInteger('user_role')->default(0);
            $table->tinyInteger('mod_check')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->tinyInteger('view_all_cases')->default(1);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
