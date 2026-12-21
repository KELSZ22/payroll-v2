<?php

namespace App\Features\Departments\Actions;

use App\Features\AccessControl\Services\AccessScopeService;
use App\Features\AuditLogs\Services\AuditLogger;
use App\Features\Departments\Models\Department;
use App\Features\Departments\Models\DepartmentAssignment;
use App\Features\Departments\Models\DepartmentTransfer;
use App\Features\Employees\Models\Employee;
use App\Models\User;
use App\Shared\Enums\DepartmentAssignmentType;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransferDepartmentMemberAction
{
    public function __construct(
        private AccessScopeService $accessScopeService,
        private AuditLogger $auditLogger,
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
        $employee = Employee::query()->findOrFail($data['employee_id']);
        $toDepartment = Department::query()->findOrFail($data['to_department_id']);

        if (! $this->accessScopeService->canAccessDepartment($actor, $toDepartment)) {
            throw ValidationException::withMessages([
                'to_department_id' => 'You cannot transfer an employee into a department outside your access scope.',
            ]);
        }

        if (! $toDepartment->isActive()) {
            throw ValidationException::withMessages([
                'to_department_id' => 'Employees can only be transferred into an active department.',
            ]);
        }

        if ($fromDepartment->id === $toDepartment->id) {
            throw ValidationException::withMessages([
                'to_department_id' => 'Choose a different destination department.',
            ]);
        }

        $currentAssignment = $employee->assignments()
            ->active()
            ->where('department_id', $fromDepartment->id)
            ->first();

        if (! $currentAssignment instanceof DepartmentAssignment) {
            throw ValidationException::withMessages([
                'employee_id' => 'This employee is not an active member of the department.',
            ]);
        }

        $alreadyInDestination = $employee->assignments()
            ->active()
            ->where('department_id', $toDepartment->id)
            ->exists();

        if ($alreadyInDestination) {
            throw ValidationException::withMessages([
                'to_department_id' => 'This employee already has an active assignment in the destination department.',
            ]);
        }

        $type = DepartmentAssignmentType::from($data['assignment_type'] ?? $currentAssignment->assignment_type->value);

        return DB::transaction(function () use ($actor, $fromDepartment, $toDepartment, $employee, $currentAssignment, $data, $type): DepartmentTransfer {
            $currentAssignment->forceFill([
                'ends_on' => $data['effective_on'],
            ])->save();

            $toDepartment->assignments()->create([
                'employee_id' => $employee->id,
                'assignment_type' => $type,
                'starts_on' => $data['effective_on'],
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
