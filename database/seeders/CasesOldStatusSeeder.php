<?php

namespace Database\Seeders;

use App\Models\CasesOldStatus;
use Illuminate\Database\Seeder;

class CasesOldStatusSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run(): void
    {
        // Module::truncate();
        $CasesStatuses = [
            [
                'name' => 'Aktuell',
                'status' => 1,
            ],
            [
                'name' => 'Unterbrochen',
                'status' => 1,
            ],
            [
                'name' => 'Nachbetreuung',
                'status' => 1,
            ],
            [
                'name' => 'Eingestellt',
                'status' => 1,
            ],

        ];

        foreach ($CasesStatuses as $CasesOldStatus) {
            CasesOldStatus::create([
                'old_status_title' => $CasesOldStatus['name'],
                'status' => $CasesOldStatus['status'],
            ]);
        }
    }
}
