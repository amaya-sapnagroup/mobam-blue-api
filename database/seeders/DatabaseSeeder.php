<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run(): void
    {
        $this->call(UsersSeeder::class);			// Uncomment when taking live and run this database seeder
        $this->call(ModulesSeeder::class);			// Uncomment when taking live and run this database seeder
    }
}
