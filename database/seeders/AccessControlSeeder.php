<?php

namespace Database\Seeders;

use App\Features\AccessControl\Models\Permission;
use App\Features\AccessControl\Models\Role;
use App\Features\AccessControl\Models\RoleHierarchyRule;
use App\Shared\Support\PermissionCatalog;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class AccessControlSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (PermissionCatalog::all() as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (PermissionCatalog::rolePermissions() as $roleName => $permissions) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->syncPermissions($permissions);
        }

        $roles = Role::query()->pluck('id', 'name');

        foreach (PermissionCatalog::roleHierarchy() as $roleName => $rule) {
            RoleHierarchyRule::query()->updateOrCreate(
                ['role_id' => $roles[$roleName]],
                [
                    'parent_role_id' => $rule['parent'] ? $roles[$rule['parent']] : null,
                    'rank' => $rule['rank'],
                ],
            );
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
