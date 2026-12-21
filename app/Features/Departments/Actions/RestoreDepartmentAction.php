<?php

namespace App\Features\Departments\Actions;

use App\Features\AuditLogs\Services\AuditLogger;
use App\Features\Departments\Models\Department;
use App\Features\Departments\Services\DepartmentHierarchyService;
use App\Models\User;
use App\Shared\Enums\DepartmentStatus;
use Illuminate\Support\Facades\DB;

class RestoreDepartmentAction
{
    public function __construct(
        private DepartmentHierarchyService $hierarchy,
        private AuditLogger $auditLogger,
    ) {}

    public function handle(User $actor, Department $department): Department
    {
        $this->hierarchy->assertCanRestore($department);

        return DB::transaction(function () use ($actor, $department): Department {
            $oldValues = $department->only(['status', 'archived_at']);

            $department->forceFill([
                'status' => DepartmentStatus::Active,
                'archived_at' => null,
            ])->save();

            $this->auditLogger->record(
                action: 'department.restored',
                auditable: $department,
                oldValues: $oldValues,
                newValues: $department->only(['status', 'archived_at']),
                actor: $actor,
            );

            return $department->refresh();
        });
    }
}
