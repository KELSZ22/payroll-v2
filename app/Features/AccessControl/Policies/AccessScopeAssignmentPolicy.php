<?php

namespace App\Features\AccessControl\Policies;

use App\Features\AccessControl\Models\AccessScopeAssignment;
use App\Models\User;

class AccessScopeAssignmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('roles.view') || $user->can('roles.assign');
    }

    public function view(User $user, AccessScopeAssignment $assignment): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can('roles.assign');
    }

    public function update(User $user, AccessScopeAssignment $assignment): bool
    {
        return $user->can('roles.assign');
    }

    public function delete(User $user, AccessScopeAssignment $assignment): bool
    {
        return $user->can('roles.assign');
    }
}
