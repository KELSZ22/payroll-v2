<?php

namespace App\Features\AccessControl\Controllers;

use App\Features\AccessControl\Models\Permission;
use App\Features\AccessControl\Models\Role;
use App\Http\Controllers\Controller;
use App\Shared\Support\PermissionCatalog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PermissionMatrixController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $this->authorize('viewAny', Permission::class);

        $roles = Role::query()->with('permissions')->orderBy('name')->get();

        return Inertia::render('settings/access-control/permissions', [
            'permissionGroups' => PermissionCatalog::grouped(),
            'roles' => $roles->map(fn (Role $role): array => [
                'id' => $role->id,
                'name' => $role->name,
                'is_system' => $role->isSystem(),
                'permissions' => $role->permissions->pluck('name')->values(),
            ]),
            'canAssign' => $request->user()?->can('assign', Permission::class) ?? false,
        ]);
    }
}
