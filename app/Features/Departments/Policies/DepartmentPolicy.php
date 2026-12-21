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

    public function create(User $user): bool
    {
        return $user->can('departments.create');
    }

    public function update(User $user, Department $department): bool
    {
        return $user->can('departments.update')
            && $this->accessScopeService->canAccessDepartment($user, $department)
            && ! $department->isArchived();
    }

    public function archive(User $user, Department $department): bool
    {
        return $user->can('departments.archive')
            && $this->accessScopeService->canAccessDepartment($user, $department)
            && ! $department->isArchived();
    }

    public function restore(User $user, Department $department): bool
    {
        return $user->can('departments.archive')
            && $this->accessScopeService->canAccessDepartment($user, $department)
            && $department->isArchived();
    }

    public function manageMembers(User $user, Department $department): bool
    {
        return $user->can('departments.manage-members')
            && $this->accessScopeService->canAccessDepartment($user, $department)
            && ! $department->isArchived();
    }

    public function manageManagers(User $user, Department $department): bool
    {
        return $user->can('departments.manage-managers')
            && $this->accessScopeService->canAccessDepartment($user, $department)
            && ! $department->isArchived();
    }

    public function manageBudgets(User $user, Department $department): bool
    {
        return $user->can('departments.update')
            && $this->accessScopeService->canAccessDepartment($user, $department)
            && ! $department->isArchived();
    }
}
