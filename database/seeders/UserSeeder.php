<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\ModelHasRole;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {

        $superAdmin = [
            'status'  =>  'active',
            'email'  =>  'super-admin@mail.com',
            'firstName' => 'Shahid Super Admin',
            'emailVerifiedAt' => date('Y-m-d'),
            'password' => Hash::make('test'),
            'userType' => 'Super-Admin'
        ];
        User::create($superAdmin);

        $superAdminData = [
            'role_id' => '1',
            'model_type' => 'App\Models\User',
            'model_id' => '1'
        ];

        ModelHasRole::create($superAdminData);

        $admin = [
            'status'  =>  'active',
            'email'  =>  'admin@mail.com',
            'firstName' => 'Shahid Admin',
            'emailVerifiedAt' => date('Y-m-d'),
            'password' => Hash::make('test'),
            'userType' => 'Admin'
        ];


        User::create($admin);




        $adminData = [
            'role_id' => '2',
            'model_type' => 'App\Models\User',
            'model_id' => '2'
        ];


        ModelHasRole::create($adminData);
    }
}
