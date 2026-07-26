<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use App\Models\User;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::where('role_name', 'eic')->first();

        User::updateOrCreate(
            ['email' => 'admin@manusight.com'], 
            [
                'first_name' => 'Admin',
                'last_name' => 'User',
                'password' => Hash::make('Admin123!'),
                'role_id' => $role->id,
                // Line below is removed/commented out based on backend dev's instruction!
                // 'is_password_reset_required' => false, 
            ]
        );
    }
}