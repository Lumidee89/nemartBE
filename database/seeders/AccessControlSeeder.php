<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

/** Syncs roles and permissions from config/nemart.php — safe to re-run. */
class AccessControlSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('nemart.permissions') as $group => $permissions) {
            foreach ($permissions as $name => $label) {
                Permission::query()->updateOrCreate(['name' => $name], ['label' => $label, 'group' => $group]);
            }
        }

        $all = Permission::query()->pluck('id', 'name');

        foreach (config('nemart.roles') as $name => $def) {
            $role = Role::query()->updateOrCreate(['name' => $name], [
                'label' => $def['label'],
                'description' => $def['description'],
            ]);

            $ids = $def['permissions'] === ['*'] ? $all->values() : $all->only($def['permissions'])->values();
            $role->permissions()->sync($ids);
        }
    }
}
