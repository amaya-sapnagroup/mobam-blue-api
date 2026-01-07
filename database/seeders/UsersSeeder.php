<?php

namespace Database\Seeders;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UsersSeeder extends Seeder
{
    public function RandomString()
    {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $randstring = '';
        for ($i = 0; $i < 10; $i++) {
            $randstring = $characters[rand(0, strlen($characters) - 1)];
        }

        return $randstring;
    }

    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run(): void
    {
        User::truncate();
        $users = [
            [
                'first_name' => 'Staff',
                'last_name' => 'user',
                'email' => 'staff@sapnagroup.com',
                'user_type' => '2',
                'status' => '1',
                'password' => 'Paris1900@',
                'user_role' => 1,
            ],
            [
                'first_name' => 'Staff1',
                'last_name' => 'user',
                'email' => 'staff1@sapnagroup.com',
                'user_type' => '1',
                'status' => '1',
                'password' => 'Paris1900@',
            ],
            [
                'first_name' => 'Client',
                'last_name' => 'user',
                'email' => 'client@sapnagroup.com',
                'user_type' => '1',
                'status' => '1',
                'password' => 'Paris1900@',
            ],
            [
                'first_name' => 'Client1',
                'last_name' => 'user',
                'email' => 'client1@sapnagroup.com',
                'user_type' => '1', // 1=Admin
                'status' => '1',
                'password' => 'Paris1900@',
            ],
        ];
        $date = Carbon::now();
        $passwordSetDate = $date->format('Y-m-d H:i:s');
        foreach ($users as $user) {
            User::create([
                'first_name' => $user['first_name'],
                'last_name' => $user['last_name'],
                'email' => $user['email'],
                'user_type' => $user['user_type'],
                'status' => $user['status'],
                'password' => Hash::make($user['password']),
                'user_role' => (isset($user['user_role'])) ? $user['user_role'] : 0,
                'passwordSetDate' => $passwordSetDate,
            ]);
        }
    }
}
