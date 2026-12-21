<?php

namespace App\Features\AccessControl\Policies;

use App\Features\AccessControl\Models\Permission;
use App\Models\User;

class PermissionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('permissions.view');
    }

    public function view(User $user, Permission $permission): bool
    {
        return $user->can('permissions.view');
    }

    public function assign(User $user): bool
    {
        return $user->can('permissions.assign');
    }
}
