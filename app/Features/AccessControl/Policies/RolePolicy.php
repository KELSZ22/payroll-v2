<?php

namespace App\Features\AccessControl\Policies;

use App\Features\AccessControl\Models\Role;
use App\Models\User;

class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('roles.view');
    }

    public function view(User $user, Role $role): bool
    {
        return $user->can('roles.view');
    }

    public function create(User $user): bool
    {
        return $user->can('roles.create');
    }

    public function update(User $user, Role $role): bool
    {
        return $user->can('roles.update') && ! $role->isSystem();
    }

    public function delete(User $user, Role $role): bool
    {
        return $user->can('roles.delete') && ! $role->isSystem();
    }

    public function assignPermissions(User $user, Role $role): bool
    {
        return $user->can('permissions.assign');
    }

    public function assign(User $user): bool
    {
        return $user->can('roles.assign');
    }
}
