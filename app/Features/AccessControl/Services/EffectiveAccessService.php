<?php

namespace App\Features\AccessControl\Services;

use App\Models\User;
use App\Shared\Support\PermissionCatalog;

class EffectiveAccessService
{
    public function __construct(private AccessScopeService $accessScopeService) {}

    /**
     * @return array{
     *     user: array{id: int, name: string, email: string},
     *     roles: list<string>,
     *     permissions: list<string>,
     *     grantable_permissions: list<string>,
     *     scope: array{type: string, label: string, department_ids: list<int>|null, departments: list<array{id: int, name: string, code: string}>}
     * }
     */
    public function preview(User $user, ?User $viewer = null): array
    {
        $assignment = $this->accessScopeService->currentAssignment($user);
        $scopeType = $this->accessScopeService->scopeType($user);

        return [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'roles' => array_values($user->getRoleNames()->map(fn (mixed $role): string => (string) $role)->all()),
            'permissions' => array_values($user->getAllPermissions()->pluck('name')->sort()->map(fn (mixed $permission): string => (string) $permission)->all()),
            'grantable_permissions' => $viewer === null
                ? []
                : array_values(collect(PermissionCatalog::all())
                    ->filter(fn (string $permission): bool => $viewer->can($permission))
                    ->all()),
            'scope' => [
                'type' => $scopeType->value,
                'label' => $scopeType->label(),
                'department_ids' => $this->accessScopeService->departmentIdsFor($user),
                'departments' => array_values($assignment?->departments
                    ->map(fn ($department): array => [
                        'id' => $department->id,
                        'name' => $department->name,
                        'code' => $department->code,
                    ])
                    ->all() ?? []),

            ],
        ];
    }
}
