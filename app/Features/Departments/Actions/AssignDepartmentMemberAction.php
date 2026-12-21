<?php

namespace App\Features\Departments\Actions;

use App\Features\AuditLogs\Services\AuditLogger;
use App\Features\Departments\Models\Department;
use App\Features\Departments\Models\DepartmentAssignment;
use App\Features\Employees\Models\Employee;
use App\Models\User;
use App\Shared\Enums\DepartmentAssignmentType;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssignDepartmentMemberAction
{
    public function __construct(private AuditLogger $auditLogger) {}

    /**
     * @param  array{
     *     employee_id: int,
     *     assignment_type: string,
     *     starts_on: string,
     *     ends_on?: string|null
     * }  $data
     */
    public function handle(User $actor, Department $department, array $data): DepartmentAssignment
    {
        $employee = Employee::query()->findOrFail($data['employee_id']);
        $type = DepartmentAssignmentType::from($data['assignment_type']);

        if (! $employee->isActive()) {
            throw ValidationException::withMessages([
                'employee_id' => 'Only active employees can be assigned to a department.',
            ]);
        }

        if (! $department->isActive()) {
            throw ValidationException::withMessages([
                'department' => 'Employees can only be assigned to an active department.',
            ]);
        }

        $alreadyAssigned = $employee->assignments()
            ->active()
            ->where('department_id', $department->id)
            ->exists();

        if ($alreadyAssigned) {
            throw ValidationException::withMessages([
                'employee_id' => 'This employee already has an active assignment in the department.',
            ]);
        }

        if ($type === DepartmentAssignmentType::Primary) {
            $hasPrimary = $employee->assignments()
                ->active()
                ->where('assignment_type', DepartmentAssignmentType::Primary)
                ->exists();

            if ($hasPrimary) {
                throw ValidationException::withMessages([
                    'assignment_type' => 'This employee already has a primary department. Transfer them or end the current primary assignment first.',
                ]);
            }
        }

        return DB::transaction(function () use ($actor, $department, $employee, $data, $type): DepartmentAssignment {
            $assignment = $department->assignments()->create([
                'employee_id' => $employee->id,
                'assignment_type' => $type,
                'starts_on' => $data['starts_on'],
                'ends_on' => $data['ends_on'] ?? null,
            ]);

            $this->auditLogger->record(
                action: 'department.member_assigned',
                auditable: $department,
                newValues: [
                    'employee_id' => $employee->id,
                    'assignment_type' => $type->value,
                    'starts_on' => $assignment->starts_on->toDateString(),
                ],
                actor: $actor,
            );

            return $assignment->load('employee');
        });
    }
}
