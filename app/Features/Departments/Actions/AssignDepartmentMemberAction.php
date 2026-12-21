<?php

namespace App\Features\Departments\Actions;

use App\Features\AuditLogs\Services\AuditLogger;
use App\Features\Departments\Models\Department;
use App\Features\Departments\Models\DepartmentAssignment;
use App\Features\Departments\Services\DepartmentAssignmentService;
use App\Features\Employees\Models\Employee;
use App\Features\Employees\Services\EmployeeQueryService;
use App\Models\User;
use App\Shared\Enums\DepartmentAssignmentType;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssignDepartmentMemberAction
{
    public function __construct(private AuditLogger $auditLogger, private DepartmentAssignmentService $assignments, private EmployeeQueryService $employees) {}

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
        return DB::transaction(function () use ($actor, $department, $data): DepartmentAssignment {
            $employee = Employee::query()->lockForUpdate()->findOrFail($data['employee_id']);
            abort_unless($this->employees->canManage($actor, $employee), 403);
            $type = DepartmentAssignmentType::from($data['assignment_type']);
            if (! $employee->isActive() || ! $department->isActive()) {
                throw ValidationException::withMessages(['employee_id' => 'Only active employees can be assigned to active departments.']);
            }
            if ($data['ends_on'] ?? null) {
                if ($data['ends_on'] <= $data['starts_on']) {
                    throw ValidationException::withMessages(['ends_on' => 'The end date must be after the start date.']);
                }
            }
            $this->assignments->ensureAvailable($employee, $department->id, $type, $data['starts_on'], $data['ends_on'] ?? null);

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
