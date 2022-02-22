<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\CasesStatus;
use Illuminate\Support\Facades\Hash;

class CasesStatusSeeder extends Seeder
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
          'name' => 'Ziele erreicht',
          'status'=> 1
        ],
        [ 
            'name' => 'Familie verzogen ',
            'status'=> 1
        ],
        [ 
        'name' => 'Kein Interesse mehr',
        'status'=> 1
        ],
        [ 
        'name' => 'Sonstiges',
        'status'=> 1
        ],

    ];

foreach($CasesStatuses as $CasesStatus)
{
    CasesStatus::create([
'case_status_title' => $CasesStatus['name'],
'status' => $CasesStatus['status']
]);
}
    }
}