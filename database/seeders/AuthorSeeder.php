<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class AuthorSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $author = User::updateOrCreate(
            ['email' => 'author@manusight.test'],
            [
                'first_name'        => 'Andres',
                'last_name'         => 'Cruz',
                'password'          => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        if (class_exists(Role::class)) {
            Role::firstOrCreate(['name' => 'author', 'guard_name' => 'web']);
            if (!$author->hasRole('author')) {
                $author->assignRole('author');
            }
        }
    }
}