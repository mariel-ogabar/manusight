<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // NOTE: 'publication_director' was removed - User::getDashboardRoute()
        // points it at 'publication-director.dashboard', which has no matching
        // route/view in routes/web.php, so anyone assigned that role would hit
        // a RouteNotFoundException on login.
        //
        // NOTE: 'twg_copyeditor' and 'twg_typesetter' were merged into a single
        // 'twg_member' role - the app never actually branched behavior on
        // those two role names (same TwgController dashboard/routes for both);
        // the copyeditor/typesetter distinction is handled per-manuscript via
        // the assigned_copyeditor_id / assigned_typesetter_id columns instead.
        $roles = [
            'eic',
            'author',
            'reviewer',
            'editor',
            'twg_coordinator',
            'twg_member',
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate(
                ['name' => $role, 'guard_name' => 'web']
            );
        }
    }
}