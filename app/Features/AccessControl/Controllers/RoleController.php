<?php

namespace App\Features\AccessControl\Controllers;

use App\Features\AccessControl\Actions\CreateRoleAction;
use App\Features\AccessControl\Actions\DeleteRoleAction;
use App\Features\AccessControl\Actions\SyncRolePermissionsAction;
use App\Features\AccessControl\Actions\UpdateRoleAction;
use App\Features\AccessControl\Models\Role;
use App\Features\AccessControl\Requests\StoreRoleRequest;
use App\Features\AccessControl\Requests\SyncRolePermissionsRequest;
use App\Features\AccessControl\Requests\UpdateRoleRequest;
use App\Http\Controllers\Controller;
use App\Shared\Support\PermissionCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RoleController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Role::class);

        return Inertia::render('settings/access-control/roles/index', [
            'roles' => Role::query()
                ->withCount(['permissions', 'users'])
                ->with('hierarchyRule')
                ->orderBy('name')
                ->get()
                ->map(fn (Role $role): array => [
                    'id' => $role->id,
                    'name' => $role->name,
                    'is_system' => $role->isSystem(),
                    'permissions_count' => $role->permissions_count,
                    'users_count' => $role->users_count,
                    'rank' => $role->hierarchyRule?->rank,
                ]),
            'can' => [
                'create' => $request->user()?->can('create', Role::class) ?? false,
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', Role::class);

        return Inertia::render('settings/access-control/roles/create', [
            'permissionGroups' => PermissionCatalog::grouped(),
            'grantablePermissions' => collect(PermissionCatalog::all())
                ->filter(fn (string $permission): bool => $request->user()?->can($permission) ?? false)
                ->values(),
        ]);
    }

    public function store(StoreRoleRequest $request, CreateRoleAction $createRole): RedirectResponse
    {
        $createRole->handle($request->user(), [
            'name' => $request->string('name')->toString(),
            'permissions' => array_values(array_map(strval(...), $request->validated('permissions') ?? [])),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Role created.')]);

        return to_route('access-control.roles.index');
    }

    public function edit(Request $request, Role $role): Response
    {
        $this->authorize('view', $role);

        $role->load('permissions');

        return Inertia::render('settings/access-control/roles/edit', [
            'role' => [
                'id' => $role->id,
                'name' => $role->name,
                'is_system' => $role->isSystem(),
                'permissions' => $role->permissions->pluck('name')->values(),
            ],
            'permissionGroups' => PermissionCatalog::grouped(),
            'grantablePermissions' => collect(PermissionCatalog::all())
                ->filter(fn (string $permission): bool => $request->user()?->can($permission) ?? false)
                ->values(),
            'can' => [
                'update' => $request->user()?->can('update', $role) ?? false,
                'delete' => $request->user()?->can('delete', $role) ?? false,
                'assignPermissions' => $request->user()?->can('assignPermissions', $role) ?? false,
            ],
        ]);
    }

    public function update(UpdateRoleRequest $request, Role $role, UpdateRoleAction $updateRole): RedirectResponse
    {
        $updateRole->handle($request->user(), $role, [
            'name' => $request->string('name')->toString(),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Role updated.')]);

        return to_route('access-control.roles.edit', $role);
    }

    public function destroy(Request $request, Role $role, DeleteRoleAction $deleteRole): RedirectResponse
    {
        $this->authorize('delete', $role);

        $deleteRole->handle($request->user(), $role);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Role deleted.')]);

        return to_route('access-control.roles.index');
    }

    public function syncPermissions(SyncRolePermissionsRequest $request, Role $role, SyncRolePermissionsAction $syncPermissions): RedirectResponse
    {
        $syncPermissions->handle($request->user(), $role, $request->validated('permissions'));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Role permissions updated.')]);

        return back();
    }
}
