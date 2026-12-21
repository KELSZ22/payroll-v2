<?php

namespace App\Features\Employees\Policies;

use App\Features\Employees\Models\Employee;
use App\Features\Employees\Services\EmployeeQueryService;
use App\Models\User;

class EmployeePolicy
{
    public function __construct(private EmployeeQueryService $employees) {}

    public function viewAny(User $user): bool
    {
        return $user->can('employees.view');
    }

    public function view(User $user, Employee $employee): bool
    {
        return $user->can('employees.view') && $this->employees->visible($user)->whereKey($employee->id)->exists();
    }

    public function create(User $user): bool
    {
        $ids = $this->employees->departmentIds($user);

        return $user->can('employees.create') && ($ids === null || $ids !== []);
    }

    public function update(User $user, Employee $employee): bool
    {
        return $user->can('employees.update') && $employee->status->value !== 'archived'
            && $this->employees->canManage($user, $employee);
    }

    public function archive(User $user, Employee $employee): bool
    {
        return $user->can('employees.archive') && $employee->status->value !== 'archived'
            && $this->employees->canManage($user, $employee);
    }

    public function restore(User $user, Employee $employee): bool
    {
        return $user->can('employees.archive') && $employee->status->value === 'archived'
            && $this->employees->canManage($user, $employee);
    }

    public function transfer(User $user, Employee $employee): bool
    {
        return $user->can('employees.transfer') && $employee->isActive()
            && $this->employees->canManage($user, $employee);
    }
}
