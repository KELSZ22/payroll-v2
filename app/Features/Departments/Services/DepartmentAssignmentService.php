<?php

namespace App\Features\Departments\Services;

use App\Features\Departments\Models\DepartmentAssignment;
use App\Features\Employees\Models\Employee;
use App\Shared\Enums\DepartmentAssignmentType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class DepartmentAssignmentService
{
    public function ensureAvailable(Employee $employee, int $departmentId, DepartmentAssignmentType $type, string $startsOn, ?string $endsOn = null, ?int $excluding = null): void
    {
        $overlapping = $employee->assignments()
            ->when($excluding !== null, fn (Builder $query) => $query->whereKeyNot($excluding))
            ->where(fn (Builder $query) => $query->whereNull('ends_on')->orWhereDate('ends_on', '>', $startsOn))
            ->when($endsOn !== null, fn (Builder $query) => $query->whereDate('starts_on', '<', $endsOn))
            ->get();

        if ($overlapping->contains('department_id', $departmentId)) {
            throw ValidationException::withMessages(['employee_id' => 'This employee already has an overlapping assignment in the department.']);
        }

        if ($type === DepartmentAssignmentType::Primary && $overlapping->contains(fn (DepartmentAssignment $assignment): bool => $assignment->assignment_type === DepartmentAssignmentType::Primary)) {
            throw ValidationException::withMessages(['assignment_type' => 'This employee already has a primary department during this period.']);
        }
    }
}
