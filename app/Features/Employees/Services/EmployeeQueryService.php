<?php

namespace App\Features\Employees\Services;

use App\Features\AccessControl\Services\AccessScopeService;
use App\Features\Departments\Models\Department;
use App\Features\Employees\Models\Employee;
use App\Models\User;
use App\Shared\Enums\AccessScopeType;
use Illuminate\Database\Eloquent\Builder;

class EmployeeQueryService
{
    public function __construct(private AccessScopeService $scopes) {}

    /** @return list<int>|null */
    public function departmentIds(User $user): ?array
    {
        if ($this->scopes->scopeType($user) === AccessScopeType::OwnTeam) {
            return array_values(Department::query()->whereHas('managers', fn (Builder $query) => $query->active()->where('user_id', $user->id))
                ->pluck('id')->map(fn (mixed $id): int => (int) $id)->all());
        }

        return $this->scopes->departmentIdsFor($user);
    }

    /** @return Builder<Employee> */
    public function visible(User $user): Builder
    {
        $query = Employee::query();
        $ids = $this->departmentIds($user);

        if ($ids === null) {
            return $query;
        }

        if ($this->scopes->scopeType($user) === AccessScopeType::OwnRecords) {
            return $query->where('user_id', $user->id);
        }

        return $query->whereHas('assignments', fn (Builder $query) => $query->active()->whereIn('department_id', $ids));
    }

    public function canManage(User $user, Employee $employee): bool
    {
        if ($this->scopes->scopeType($user) === AccessScopeType::OwnRecords) {
            return false;
        }

        $ids = $this->departmentIds($user);

        return $ids === null || ($this->visible($user)->whereKey($employee->id)->exists()
            && ! $employee->assignments()->where(function (Builder $query): void {
                $query->whereNull('ends_on')->orWhereDate('ends_on', '>', today());
            })->whereNotIn('department_id', $ids)->exists());
    }
}
