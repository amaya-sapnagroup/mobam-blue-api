<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Settings;
use Illuminate\Support\Facades\Hash;
class SettingsSeeder extends Seeder
{
	
	 
	
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
		Settings::truncate(); 
	   
		Settings::create([
		   'value' => "lars.mueller@mobam.de",
		   'var_type' => "TO_EMAIL_BEWILLIGUNGSZEITRAUM_MODULE",
		   'updated_by' => 4,
		   
		]);
	   
    }
}
