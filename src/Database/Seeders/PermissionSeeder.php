<?php

namespace Nawasara\Wifi\Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'wifi.point.view',
            'wifi.point.create',
            'wifi.point.update',
            'wifi.point.delete',
            // Terpisah dari wifi.point.*: sesi memuat email dan perangkat warga.
            'wifi.session.view',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $role = Role::where('name', 'developer')->first();

        if ($role) {
            $role->givePermissionTo($permissions);
        }
    }
}
