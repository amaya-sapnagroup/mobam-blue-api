<?php

namespace Database\Seeders;

use App\Models\RoleModule;
use App\Models\UserRole;
use Illuminate\Database\Seeder;

class UserRolesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run(): void
    {
        UserRole::truncate();
        RoleModule::truncate();

        $user_roles = [
            [
                'role_name' => 'Role 1',
                'status' => '1',
                'updated_by' => 1,
                'created_by' => 1,
            ],
        ];

        foreach ($user_roles as $user_role) {
            $role = UserRole::create([
                'role_name' => $user_role['role_name'],
                'status' => $user_role['status'],
                'updated_by' => $user_role['updated_by'],
                'created_by' => $user_role['created_by'],
            ]);

            $modules_arr = [7, 8, 9, 10, 11, 12, 13];
            foreach ($modules_arr as $module_id) {
                $MabData_array = [];
                $MabData_array['user_role_id'] = $role->id;
                $MabData_array['module_id'] = $module_id;
                $MabData_array['read_perm'] = 1;
                $MabData_array['create_perm'] = 1;
                $MabData_array['delete_perm'] = 1;
                $mab = RoleModule::create($MabData_array);
            }

        }
    }
}
