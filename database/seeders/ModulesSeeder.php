<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Module;
use Illuminate\Support\Facades\Hash;
class ModulesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
       // Module::truncate(); 
	   $modules = [ 
					[ 
					  'name' => 'Users',
					  'webpath' => 'user',
					],
					[ 
					  'name' => 'Navigation',
					  'webpath' => 'nav',
					],
					[ 
					  'name' => 'Articles',
					  'webpath' => 'article',
					],
					[ 
					  'name' => 'Customer',
					  'webpath' => 'customer',
					],
				 ];

	  foreach($modules as $module)
	  {
		  Module::create([
		   'name' => $module['name'],
		   'webpath' => $module['webpath'],
		 ]);
	   }
    }
}
