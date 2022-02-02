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
					  'name' => 'Integrationsdienst',
					  'webpath' => 'Integration/',
					  'modulepath'=>'Integration/',
					  'icon' => 'plus',
					  'order' => 1,
					  'parent_module_id' => 0,
					  'apipath' => '',
					  'status'=> 1
					],
					[ 
					  'name' => 'Fälle',
					  'webpath' => '/Integration/IntegrationCases/List',
					  'modulepath'=>'/Integration/IntegrationCases',
					  'icon' => 'university',
					  'order' => 2,
					  'parent_module_id' => 1,
					  'apipath' => 'stammdaten/data/list',
					  'status'=> 1
					],
					[ 
					  'name' => 'Maßnahmen',
					  'webpath' => '/Integration/IntegrationVariables/List',
					  'modulepath' => '/Integration/IntegrationVariables',
					  'icon' => 'clipboard-list',
					  'order' => 3,
					  'parent_module_id' => 1,
					  'apipath' => 'variable/data/list',
					  'status'=> 1
					],
					[ 
					  'name' => 'Ämter',
					  'webpath' => '/Integration/IntegrationJugendamt/List',
					  'modulepath' => '/Integration/IntegrationJugendamt',
					  'icon' => 'store',
					  'order' => 4,
					  'parent_module_id' => 1,
					  'apipath' => 'jugendamt/data/list',
					  'status'=> 1
					],
					[ 
						'name' => 'Ansprechpartner',
						'webpath' => '/Integration/IntegrationContactPartner/List',
						'modulepath' => '/Integration/IntegrationContactPartner',
						'icon' => 'handshake',
						'order' => 5,
						'parent_module_id' => 1,
						'apipath' => 'contactPartner/data/list',
						'status'=> 1
					],
					[ 
						'name' => 'Benutzer',
						'webpath' => '/Integration/Users/List',
						'modulepath' => '/Integration/Users',
						'icon' => 'users',
						'order' => 6,
						'parent_module_id' => 1,
						'apipath' => 'user/data/list',
						'status'=> 1
					],
					[ 
						'name' => 'Urlaub',
						'webpath' => 'Integration/Urlaub',
						'modulepath' => 'Integration/Urlaub',
						'icon' => 'user-shield',
						'order' => 7,
						'parent_module_id' => 1,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Feiertage',
						'webpath' => '/Integration/Urlaub/Holidays/List',
						'modulepath' => '/Integration/Urlaub/Holidays',
						'icon' => 'mug-hot',
						'order' => 8,
						'parent_module_id' => 7,
						'apipath' => 'holiday/data/list',
						'status'=> 1
					],
					[ 
						'name' => 'Urlaubskalender',
						'webpath' => '/Integration/Urlaub/HolidayCalendar/List',
						'modulepath' => '/Integration/Urlaub/HolidayCalendar/List',
						'icon' => 'calendar-check',
						'order' => 9,
						'parent_module_id' => 7,
						'apipath' => 'holiday/data/holEventList',
						'status'=> 1
					],
					[ 
						'name' => 'Feste Mitarbeiter Urlaub',
						'webpath' => '/Integration/Urlaub/Festemitarbeiter/List',
						'modulepath' => '/Integration/Urlaub/Festemitarbeiter',
						'icon' => 'calendar',
						'order' => 10,
						'parent_module_id' => 7,
						'apipath' => 'festemitarbeiterurlaub/data/list',
						'status'=> 1
					],
					[ 
						'name' => 'Freie Mitarbeiter Urlaub',
						'webpath' => '/Integration/Urlaub/Freiermitarbeiter/List',
						'modulepath' => '/Integration/Urlaub/Freiermitarbeiter',
						'icon' => 'calendar-alt',
						'order' => 11,
						'parent_module_id' => 7,
						'apipath' => 'festemitarbeiterurlaub/data/list?fester=1',
						'status'=> 1
					],
					[ 
						'name' => 'Feste Mitarbeiter Krankentage',
						'webpath' => '/Integration/Urlaub/SickDays/List',
						'modulepath' => '/Integration/Urlaub/SickDays',
						'icon' => 'calendar-plus',
						'order' => 12,
						'parent_module_id' => 7,
						'apipath' => 'sickday/data/list',
						'status'=> 1
					],
					[ 
						'name' => 'Urlaubsliste',
						'webpath' => '/Integration/Urlaub/holidayList/HolidayList',
						'modulepath' => '/Integration/Urlaub/holidayList/HolidayList',
						'icon' => 'table',
						'order' => 13,
						'parent_module_id' => 7,
						'apipath' => 'user/data/userDropDownList',
						'status'=> 1
					],
					[ 
						'name' => 'Monate schließen',
						'webpath' => '/Integration/MonthClosed/List',
						'modulepath' => '/Integration/MonthClosed',
						'icon' => 'book',
						'order' => 14,
						'parent_module_id' => 0,
						'apipath' => 'monthclosed/data/list',
						'status'=> 1
					],
					[ 
						'name' => 'Settings',
						'webpath' => '/settings',
						'modulepath' => '/settings',
						'icon' => 'cog',
						'order' => 15,
						'parent_module_id' => 0,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Rollen',
						'webpath' => '/settings/UserRole/List',
						'modulepath' => '/settings/UserRole',
						'icon' => 'user-cog',
						'order' => 16,
						'parent_module_id' => 15,
						'apipath' => 'userroles/data/list',
						'status'=> 1
					],
					[ 
						'name' => 'Profile',
						'webpath' => '/settings/profile/',
						'modulepath' => '/settings/profile/',
						'icon' => 'user-circle',
						'order' => 17,
						'parent_module_id' => 15,
						'apipath' => 'user/profile',
						'status'=> 3
					],
					[ 
						'name' => 'Password Reset',
						'webpath' => '/settings/user/password-reset',
						'modulepath' => '/settings/user/password-reset',
						'icon' => 'key',
						'order' => 18,
						'parent_module_id' => 15,
						'apipath' => 'user/password/reset',
						'status'=> 3
					],
					[ 
						'name' => 'Rechnungen',
						'webpath' => '/Integration/invoices/generate',
						'modulepath' => '/Integration/invoices/generate',
						'icon' => 'money-bill-alt',
						'order' => 19,
						'parent_module_id' => 1,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Rechnungen',
						'webpath' => '/invoices/generate',
						'modulepath' => '/invoices/generate',
						'icon' => 'money-bill-alt',
						'order' => 20,
						'parent_module_id' => 0,
						'apipath' => '',
						'status'=> 1
					]
				];

	  foreach($modules as $module)
	  {
		  Module::create([
		   'name' => $module['name'],
		   'webpath' => $module['webpath'],
		   'module_path' => $module['modulepath'],
		   'module_icon' => $module['icon'],
		   'order_no' => $module['order'],
		   'parent_module_id' => $module['parent_module_id'],
		   'apipath' => $module['apipath'],
		   'status' => $module['status']
		 ]);
	   }
    }
}