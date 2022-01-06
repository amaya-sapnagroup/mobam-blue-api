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
					  'icon' => 'plus',
					  'order' => 1,
					  'parent_module_id' => 0,
					  'apipath' => ''
					],
					[ 
					  'name' => 'Fälle',
					  'webpath' => '/Integration/IntegrationCases/List',
					  'icon' => 'university',
					  'order' => 2,
					  'parent_module_id' => 1,
					  'apipath' => 'stammdaten/data/list'
					],
					[ 
					  'name' => 'Maßnahmen',
					  'webpath' => '/Integration/IntegrationVariables/List',
					  'icon' => 'clipboard-list',
					  'order' => 3,
					  'parent_module_id' => 1,
					  'apipath' => 'variable/data/list'
					],
					[ 
					  'name' => 'Ämter',
					  'webpath' => '/Integration/IntegrationJugendamt/List',
					  'icon' => 'store',
					  'order' => 4,
					  'parent_module_id' => 1,
					  'apipath' => 'jugendamt/data/list'
					],
					[ 
						'name' => 'Ansprechpartner',
						'webpath' => '/Integration/IntegrationContactPartner/List',
						'icon' => 'handshake',
						'order' => 5,
						'parent_module_id' => 1,
						'apipath' => 'contactPartner/data/list'
					],
					[ 
						'name' => 'Benutzer',
						'webpath' => '/Integration/Users/List',
						'icon' => 'users',
						'order' => 6,
						'parent_module_id' => 1,
						'apipath' => 'user/data/list'
					],
					[ 
						'name' => 'Urlaub',
						'webpath' => 'Integration/Urlaub',
						'icon' => 'user-shield',
						'order' => 7,
						'parent_module_id' => 1,
						'apipath' => ''
					],
					[ 
						'name' => 'Feiertage',
						'webpath' => '/Integration/Urlaub/Holidays/List',
						'icon' => 'mug-hot',
						'order' => 8,
						'parent_module_id' => 7,
						'apipath' => 'holiday/data/list'
					],
					[ 
						'name' => 'Urlaubskalender',
						'webpath' => '/Integration/Urlaub/HolidayCalendar/List',
						'icon' => 'calendar-check',
						'order' => 9,
						'parent_module_id' => 7,
						'apipath' => 'holiday/data/holEventList'
					],
					[ 
						'name' => 'Feste Mitarbeiter Urlaub',
						'webpath' => '/Integration/Urlaub/Festemitarbeiter/List',
						'icon' => 'calendar',
						'order' => 10,
						'parent_module_id' => 7,
						'apipath' => 'festemitarbeiterurlaub/data/list'
					],
					[ 
						'name' => 'Freie Mitarbeiter Urlaub',
						'webpath' => '/Integration/Urlaub/Freiermitarbeiter/List',
						'icon' => 'calendar-alt',
						'order' => 11,
						'parent_module_id' => 7,
						'apipath' => 'festemitarbeiterurlaub/data/list?fester=1'
					],
					[ 
						'name' => 'Feste Mitarbeiter Krankentage',
						'webpath' => '/Integration/Urlaub/SickDays/List',
						'icon' => 'calendar-plus',
						'order' => 12,
						'parent_module_id' => 7,
						'apipath' => 'sickday/data/list'
					],
					[ 
						'name' => 'Urlaubsliste',
						'webpath' => '/Integration/Urlaub/holidayList/HolidayList',
						'icon' => 'table',
						'order' => 13,
						'parent_module_id' => 7,
						'apipath' => 'user/data/userDropDownList'
					],
					[ 
						'name' => 'Monate schließen',
						'webpath' => '/Integration/MonthClosed/List',
						'icon' => 'book',
						'order' => 14,
						'parent_module_id' => 0,
						'apipath' => 'monthclosed/data/list'
					],
					[ 
						'name' => 'Settings',
						'webpath' => '/settings',
						'icon' => 'cog',
						'order' => 15,
						'parent_module_id' => 0,
						'apipath' => ''
					],
					[ 
						'name' => 'Role',
						'webpath' => '/settings/UserRole/List',
						'icon' => 'user-cog',
						'order' => 16,
						'parent_module_id' => 15,
						'apipath' => 'userroles/data/list'
					],
					[ 
						'name' => 'Profile',
						'webpath' => '/settings/profile/',
						'icon' => 'user-circle',
						'order' => 17,
						'parent_module_id' => 15,
						'apipath' => 'user/profile'
					],
					[ 
						'name' => 'Password Reset',
						'webpath' => '/settings/user/password-reset',
						'icon' => 'key',
						'order' => 18,
						'parent_module_id' => 15,
						'apipath' => 'user/password/reset'
					],
				 ];

	  foreach($modules as $module)
	  {
		  Module::create([
		   'name' => $module['name'],
		   'webpath' => $module['webpath'],
		   'module_icon' => $module['icon'],
		   'order_no' => $module['order'],
		   'parent_module_id' => $module['parent_module_id'],
		   'apipath' => $module['apipath']
		 ]);
	   }
    }
}
