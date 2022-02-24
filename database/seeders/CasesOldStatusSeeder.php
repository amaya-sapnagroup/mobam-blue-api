<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\CasesOldStatus;
use Illuminate\Support\Facades\Hash;

class CasesOldStatusSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Module::truncate(); 
	   $CasesStatuses = [ 
        [ 
          'name' => 'Aktuell',
          'status'=> 1
        ],
        [ 
        'name' => 'Unterbrochen',
        'status'=> 1
        ],
        [ 
        'name' => 'Nachbetreuung',
        'status'=> 1
        ],
        [ 
        'name' => 'Eingestellt',
        'status'=> 1
        ],

    ];

foreach($CasesStatuses as $CasesOldStatus)
{
    CasesOldStatus::create([
'old_status_title' => $CasesOldStatus['name'],
'status' => $CasesOldStatus['status']
]);
}
    }
}