<?php

namespace App\Shared\Support;

use App\Features\AccessControl\Services\AccessScopeService;
use App\Features\Departments\Models\Department;
use App\Features\Employees\Models\Employee;
use App\Features\Employees\Services\EmployeeQueryService;
use App\Models\User;
use App\Shared\Enums\AccessScopeType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class WorkforceScope
{
    public function __construct(private EmployeeQueryService $employees, private AccessScopeService $scopes) {}

    public function department(User $actor, int $departmentId): bool
    {
        $ids = $this->employees->departmentIds($actor);

        return $ids === null || in_array($departmentId, $ids, true);
    }

    /** @template T of \Illuminate\Database\Eloquent\Model
     * @param  Builder<T>  $query
     * @return Builder<T>
     */
    public function departments(Builder $query, User $actor, bool $ownRecords = false): Builder
    {
        if ($ownRecords && $this->scopes->scopeType($actor) === AccessScopeType::OwnRecords) {
            return $query->whereHas('employee', fn (Builder $employee) => $employee->where('user_id', $actor->id));
        }
        $ids = $this->employees->departmentIds($actor);

        return $query->when($ids !== null, fn (Builder $query) => $query->whereIn('department_id', $ids));
    }

    public function attendance(User $actor, int $departmentId, Employee $employee): bool
    {
        if ($this->scopes->scopeType($actor) === AccessScopeType::OwnRecords) {
            return $employee->user_id === $actor->id;
        }

        return $this->department($actor, $departmentId);
    }

    /** @return Collection<int, Department> */
    public function departmentOptions(User $actor): Collection
    {
        $ids = $this->employees->departmentIds($actor);

        return Department::query()->where('status', 'active')->when($ids !== null, fn (Builder $query) => $query->whereIn('id', $ids))
            ->orderBy('name')->get(['id', 'name']);
    }

    /** @return Builder<Employee> */
    public function employees(User $actor): Builder
    {
        return $this->employees->visible($actor);
    }
}
