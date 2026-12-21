<?php

namespace App\Features\Departments\Actions;

use App\Features\AuditLogs\Services\AuditLogger;
use App\Features\Departments\Models\Department;
use App\Features\Departments\Models\DepartmentAssignment;
use App\Features\Departments\Models\DepartmentTransfer;
use App\Features\Departments\Services\DepartmentAssignmentService;
use App\Features\Employees\Models\Employee;
use App\Features\Employees\Services\EmployeeQueryService;
use App\Models\User;
use App\Shared\Enums\DepartmentAssignmentType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class TransferDepartmentMemberAction
{
    public function __construct(
        private EmployeeQueryService $employees,
        private AuditLogger $auditLogger,
        private DepartmentAssignmentService $assignments,
    ) {}

    /**
     * @param  array{
     *     employee_id: int,
     *     to_department_id: int,
     *     assignment_type?: string|null,
     *     effective_on: string,
     *     reason?: string|null
     * }  $data
     */
    public function handle(User $actor, Department $fromDepartment, array $data): DepartmentTransfer
    {
        return DB::transaction(function () use ($actor, $fromDepartment, $data): DepartmentTransfer {
            $employee = Employee::query()->lockForUpdate()->findOrFail($data['employee_id']);
            Gate::forUser($actor)->authorize('transfer', $employee);
            $toDepartment = Department::query()->findOrFail($data['to_department_id']);
            $departmentIds = $this->employees->departmentIds($actor);
            if ($departmentIds !== null && (! in_array($fromDepartment->id, $departmentIds, true)
                || ! in_array($toDepartment->id, $departmentIds, true))) {
                throw ValidationException::withMessages(['to_department_id' => 'The source and destination must be within your access scope.']);
            }
            if (! $employee->isActive() || ! $fromDepartment->isActive() || ! $toDepartment->isActive() || $fromDepartment->id === $toDepartment->id) {
                throw ValidationException::withMessages(['to_department_id' => 'Choose a different active department for an active employee.']);
            }
            $currentAssignment = $employee->assignments()->active()->where('department_id', $fromDepartment->id)->first();
            if (! $currentAssignment instanceof DepartmentAssignment) {
                throw ValidationException::withMessages(['employee_id' => 'This employee is not an active member of the department.']);
            }
            if ($data['effective_on'] < today()->toDateString() || $data['effective_on'] < $currentAssignment->starts_on->toDateString()
                || ($currentAssignment->ends_on !== null && $data['effective_on'] >= $currentAssignment->ends_on->toDateString())) {
                throw ValidationException::withMessages(['effective_on' => 'Choose a date within the current assignment, today or later.']);
            }
            $type = DepartmentAssignmentType::from($data['assignment_type'] ?? $currentAssignment->assignment_type->value);
            $endsOn = $currentAssignment->ends_on?->toDateString();
            $this->assignments->ensureAvailable($employee, $toDepartment->id, $type, $data['effective_on'], $endsOn, $currentAssignment->id);

            $currentAssignment->forceFill([
                'ends_on' => $data['effective_on'],
            ])->save();

            $toDepartment->assignments()->create([
                'employee_id' => $employee->id,
                'assignment_type' => $type,
                'starts_on' => $data['effective_on'],
                'ends_on' => $endsOn,
            ]);

            $transfer = DepartmentTransfer::query()->create([
                'employee_id' => $employee->id,
                'from_department_id' => $fromDepartment->id,
                'to_department_id' => $toDepartment->id,
                'assignment_type' => $type,
                'effective_on' => $data['effective_on'],
                'reason' => $data['reason'] ?? null,
                'transferred_by' => $actor->id,
            ]);

            $this->auditLogger->record(
                action: 'department.member_transferred',
                auditable: $employee,
                oldValues: [
                    'department_id' => $fromDepartment->id,
                    'assignment_type' => $currentAssignment->assignment_type->value,
                ],
                newValues: [
                    'department_id' => $toDepartment->id,
                    'assignment_type' => $type->value,
                    'effective_on' => $data['effective_on'],
                    'reason' => $data['reason'] ?? null,
                ],
                actor: $actor,
            );

            return $transfer->load(['employee', 'fromDepartment', 'toDepartment']);
        });
    }
}
