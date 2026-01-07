<?php

namespace Database\Seeders;

use App\Models\CasesEingestelltStatus;
use Illuminate\Database\Seeder;

class CasesEingestelltStatusSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run(): void
    {
        //
        $EingestelltStatuses = [
            [
                'name' => 'Ziele erreicht',
                'status' => 1,
            ],
            [
                'name' => 'Familie verzogen ',
                'status' => 1,
            ],
            [
                'name' => 'Kein Interesse mehr',
                'status' => 1,
            ],
            [
                'name' => 'Sonstiges',
                'status' => 1,
            ],

        ];

        foreach ($EingestelltStatuses as $CasesEingestelltStatus) {
            CasesEingestelltStatus::create([
                'eingestellt_status_title' => $CasesEingestelltStatus['name'],
                'status' => $CasesEingestelltStatus['status'],
            ]);
        }
    }
}
