<?php

namespace App\Features\Departments\Policies;

use App\Features\AccessControl\Services\AccessScopeService;
use App\Features\Departments\Models\Department;
use App\Models\User;

class DepartmentPolicy
{
    public function __construct(private AccessScopeService $accessScopeService) {}

    public function viewAny(User $user): bool
    {
        return $user->can('departments.view');
    }

    public function view(User $user, Department $department): bool
    {
        return $user->can('departments.view')
            && $this->accessScopeService->canAccessDepartment($user, $department);
    }
}
