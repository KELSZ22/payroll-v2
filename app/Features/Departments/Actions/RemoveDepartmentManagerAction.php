<?php

namespace App\Features\Departments\Actions;

use App\Features\AuditLogs\Services\AuditLogger;
use App\Features\Departments\Models\Department;
use App\Features\Departments\Models\DepartmentManager;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RemoveDepartmentManagerAction
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function handle(User $actor, Department $department, DepartmentManager $manager): void
    {
        if ($manager->department_id !== $department->id) {
            throw ValidationException::withMessages([
                'manager' => 'This manager assignment does not belong to the department.',
            ]);
        }

        DB::transaction(function () use ($actor, $department, $manager): void {
            $oldValues = [
                'user_id' => $manager->user_id,
                'role' => $manager->role->value,
                'ends_on' => $manager->ends_on?->toDateString(),
            ];

            $manager->forceFill([
                'ends_on' => now()->toDateString(),
            ])->save();

            $this->auditLogger->record(
                action: 'department.manager_removed',
                auditable: $department,
                oldValues: $oldValues,
                newValues: [
                    'user_id' => $manager->user_id,
                    'role' => $manager->role->value,
                    'ends_on' => $manager->ends_on?->toDateString(),
                ],
                actor: $actor,
            );
        });
    }
}
