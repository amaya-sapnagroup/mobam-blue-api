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
					  'icon' => 'faPlus',
					  'order' => 1,
					  'parent_module_id' => 0,
					],
					[ 
					  'name' => 'Fälle',
					  'webpath' => '/Integration/IntegrationCases/List',
					  'icon' => 'faUniversity',
					  'order' => 2,
					  'parent_module_id' => 1,
					],
					[ 
					  'name' => 'Maßnahmen',
					  'webpath' => '/Integration/IntegrationVariables/List',
					  'icon' => 'faClipboardList',
					  'order' => 3,
					  'parent_module_id' => 1,
					],
					[ 
					  'name' => 'Ämter',
					  'webpath' => '/Integration/IntegrationJugendamt/List',
					  'icon' => 'faStore',
					  'order' => 4,
					  'parent_module_id' => 1,
					],
					[ 
						'name' => 'Ansprechpartner',
						'webpath' => '/Integration/IntegrationContactPartner/List',
						'icon' => 'faHandshake',
						'order' => 5,
						'parent_module_id' => 1,
					],
					[ 
						'name' => 'Benutzer',
						'webpath' => '/Integration/Users/List',
						'icon' => 'faUsers',
						'order' => 6,
						'parent_module_id' => 1,
					],
					[ 
						'name' => 'Urlaub',
						'webpath' => 'Integration/Urlaub',
						'icon' => 'faUserShield',
						'order' => 7,
						'parent_module_id' => 1,
					],
					[ 
						'name' => 'Feiertage',
						'webpath' => '/Integration/Urlaub/Holidays/List',
						'icon' => 'faMugHot',
						'order' => 8,
						'parent_module_id' => 7,
					],
					[ 
						'name' => 'Urlaubskalender',
						'webpath' => '/Integration/Urlaub/HolidayCalendar/List',
						'icon' => 'faCalendarCheck',
						'order' => 9,
						'parent_module_id' => 7,
					],
					[ 
						'name' => 'Feste Mitarbeiter Urlaub',
						'webpath' => '/Integration/Urlaub/Festemitarbeiter/List',
						'icon' => 'faCalendar',
						'order' => 10,
						'parent_module_id' => 7,
					],
					[ 
						'name' => 'Freie Mitarbeiter Urlaub',
						'webpath' => '/Integration/Urlaub/Freiermitarbeiter/List',
						'icon' => 'faCalendarAlt',
						'order' => 11,
						'parent_module_id' => 7,
					],
					[ 
						'name' => 'Feste Mitarbeiter Krankentage',
						'webpath' => '/Integration/Urlaub/SickDays/List',
						'icon' => 'faCalendarPlus',
						'order' => 12,
						'parent_module_id' => 7,
					],
					[ 
						'name' => 'Urlaubsliste',
						'webpath' => '/Integration/Urlaub/holidayList/HolidayList',
						'icon' => 'faTable',
						'order' => 13,
						'parent_module_id' => 7,
					],
					[ 
						'name' => 'Monate schließen',
						'webpath' => '/Integration/MonthClosed/List',
						'icon' => 'faBook',
						'order' => 14,
						'parent_module_id' => 0,
					],
					[ 
						'name' => 'Settings',
						'webpath' => '/settings',
						'icon' => 'faCog',
						'order' => 15,
						'parent_module_id' => 0,
					],
					[ 
						'name' => 'Role',
						'webpath' => '/settings/UserRole/List',
						'icon' => 'faUserCog',
						'order' => 16,
						'parent_module_id' => 15,
					],
					[ 
						'name' => 'Profile',
						'webpath' => '/settings/profile/',
						'icon' => 'faUserCircle',
						'order' => 17,
						'parent_module_id' => 15,
					],
					[ 
						'name' => 'Password Reset',
						'webpath' => '/settings/user/password-reset',
						'icon' => 'faKey',
						'order' => 18,
						'parent_module_id' => 15,
					],
				 ];

	  foreach($modules as $module)
	  {
		  Module::create([
		   'name' => $module['name'],
		   'webpath' => $module['webpath'],
		   'module_icon' => $module['icon'],
		   'order_no' => $module['order'],
		   'parent_module_id' => $module['parent_module_id']
		 ]);
	   }
    }
}
