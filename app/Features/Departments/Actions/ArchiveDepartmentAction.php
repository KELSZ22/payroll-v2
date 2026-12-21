<?php

namespace App\Features\Departments\Actions;

use App\Features\AuditLogs\Services\AuditLogger;
use App\Features\Departments\Models\Department;
use App\Features\Departments\Services\DepartmentHierarchyService;
use App\Models\User;
use App\Shared\Enums\DepartmentStatus;
use Illuminate\Support\Facades\DB;

class ArchiveDepartmentAction
{
    public function __construct(
        private DepartmentHierarchyService $hierarchy,
        private AuditLogger $auditLogger,
    ) {}

    public function handle(User $actor, Department $department): Department
    {
        $this->hierarchy->assertCanArchive($department);

        return DB::transaction(function () use ($actor, $department): Department {
            $oldValues = $department->only(['status', 'archived_at']);

            $department->forceFill([
                'status' => DepartmentStatus::Archived,
                'archived_at' => now(),
            ])->save();

            $this->auditLogger->record(
                action: 'department.archived',
                auditable: $department,
                oldValues: $oldValues,
                newValues: $department->only(['status', 'archived_at']),
                actor: $actor,
            );

            return $department->refresh();
        });
    }
}
