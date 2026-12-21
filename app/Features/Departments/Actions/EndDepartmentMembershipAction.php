<?php

namespace App\Features\Departments\Actions;

use App\Features\AuditLogs\Services\AuditLogger;
use App\Features\Departments\Models\Department;
use App\Features\Departments\Models\DepartmentAssignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EndDepartmentMembershipAction
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function handle(User $actor, Department $department, DepartmentAssignment $assignment): void
    {
        if ($assignment->department_id !== $department->id) {
            throw ValidationException::withMessages([
                'assignment' => 'This membership does not belong to the department.',
            ]);
        }

        DB::transaction(function () use ($actor, $department, $assignment): void {
            $assignment->forceFill([
                'ends_on' => now()->toDateString(),
            ])->save();

            $this->auditLogger->record(
                action: 'department.member_ended',
                auditable: $department,
                oldValues: [
                    'employee_id' => $assignment->employee_id,
                    'assignment_type' => $assignment->assignment_type->value,
                ],
                newValues: [
                    'employee_id' => $assignment->employee_id,
                    'ends_on' => $assignment->ends_on?->toDateString(),
                ],
                actor: $actor,
            );
        });
    }
}
