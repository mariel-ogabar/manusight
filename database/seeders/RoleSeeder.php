<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = [
            ['role_name' => 'eic'],
            ['role_name' => 'author'],
            ['role_name' => 'reviewer'],
            ['role_name' => 'editor'],
            ['role_name' => 'twg'],
        ];

        foreach ($roles as $role) {
            Role::create($role);
        }
    }
}
