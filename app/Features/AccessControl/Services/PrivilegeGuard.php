<?php

namespace App\Features\AccessControl\Services;

use App\Features\AccessControl\Models\Role;
use App\Features\AccessControl\Models\RoleHierarchyRule;
use App\Models\User;
use App\Shared\Enums\SystemRole;
use Illuminate\Auth\Access\AuthorizationException;

class PrivilegeGuard
{
    /**
     * @param  list<string>  $permissionNames
     */
    public function assertCanGrantPermissions(User $actor, array $permissionNames): void
    {
        $missing = collect($permissionNames)
            ->unique()
            ->reject(fn (string $permission): bool => $actor->can($permission))
            ->values();

        if ($missing->isNotEmpty()) {
            throw new AuthorizationException('You cannot grant permissions beyond your delegated authority.');
        }
    }

    /**
     * @param  list<string>  $roleNames
     */
    public function assertCanAssignRoles(User $actor, array $roleNames): void
    {
        $roles = Role::query()
            ->with('permissions')
            ->whereIn('name', $roleNames)
            ->get();

        foreach ($roles as $role) {
            $this->assertCanGrantPermissions(
                $actor,
                array_values($role->permissions->pluck('name')->map(fn (mixed $name): string => (string) $name)->all()),
            );
            $this->assertCanAssignRoleByRank($actor, $role);
        }
    }

    public function assertCanModifyRole(Role $role): void
    {
        if ($role->isSystem()) {
            throw new AuthorizationException('Protected system roles cannot be renamed or deleted.');
        }
    }

    public function assertCanAssignRoleByRank(User $actor, Role $role): void
    {
        if ($actor->hasRole(SystemRole::SystemAdministrator->value)) {
            return;
        }

        $actorRank = $this->highestRank($actor);
        $targetRank = $role->hierarchyRule instanceof RoleHierarchyRule
            ? $role->hierarchyRule->rank
            : (int) (RoleHierarchyRule::query()->where('role_id', $role->id)->value('rank') ?? 0);

        if ($targetRank >= $actorRank) {
            throw new AuthorizationException('You cannot assign a role at or above your delegated authority.');
        }
    }

    public function highestRank(User $user): int
    {
        $roleIds = $user->roles()->pluck('id');

        if ($roleIds->isEmpty()) {
            return 0;
        }

        return (int) RoleHierarchyRule::query()->whereIn('role_id', $roleIds)->max('rank');
    }
}
