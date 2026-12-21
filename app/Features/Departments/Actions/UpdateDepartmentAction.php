<?php

namespace App\Features\Departments\Actions;

use App\Features\AccessControl\Services\AccessScopeService;
use App\Features\AuditLogs\Services\AuditLogger;
use App\Features\Departments\Models\Department;
use App\Features\Departments\Services\DepartmentHierarchyService;
use App\Models\User;
use App\Shared\Enums\DepartmentStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateDepartmentAction
{
    public function __construct(
        private DepartmentHierarchyService $hierarchy,
        private AccessScopeService $accessScopeService,
        private AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array{
     *     name: string,
     *     code: string,
     *     parent_id?: int|null,
     *     description?: string|null,
     *     status?: string,
     *     requires_payroll_approval?: bool,
     *     sort_order?: int
     * }  $data
     */
    public function handle(User $actor, Department $department, array $data): Department
    {
        $parent = $this->hierarchy->resolveParent($data['parent_id'] ?? null);

        if (($data['parent_id'] ?? null) !== null && $parent === null) {
            throw ValidationException::withMessages([
                'parent_id' => 'The selected parent department is invalid.',
            ]);
        }

        if ($parent !== null && ! $this->accessScopeService->canAccessDepartment($actor, $parent)) {
            throw ValidationException::withMessages([
                'parent_id' => 'You cannot move a department under a parent outside your access scope.',
            ]);
        }

        $this->hierarchy->assertCanPlace($department, $parent);

        $status = DepartmentStatus::from($data['status'] ?? $department->status->value);

        if ($status === DepartmentStatus::Archived) {
            throw ValidationException::withMessages([
                'status' => 'Use the archive action to archive a department.',
            ]);
        }

        return DB::transaction(function () use ($actor, $department, $data, $parent, $status): Department {
            $oldValues = $department->only([
                'name',
                'code',
                'parent_id',
                'description',
                'status',
                'requires_payroll_approval',
                'sort_order',
                'path',
                'depth',
            ]);

            $department->fill([
                'name' => $data['name'],
                'code' => $data['code'],
                'description' => $data['description'] ?? null,
                'status' => $status,
                'requires_payroll_approval' => $data['requires_payroll_approval'] ?? $department->requires_payroll_approval,
                'sort_order' => $data['sort_order'] ?? $department->sort_order,
            ])->save();

            $this->hierarchy->place($department, $parent);

            $department->refresh();

            $this->auditLogger->record(
                action: 'department.updated',
                auditable: $department,
                oldValues: $oldValues,
                newValues: $department->only([
                    'name',
                    'code',
                    'parent_id',
                    'description',
                    'status',
                    'requires_payroll_approval',
                    'sort_order',
                    'path',
                    'depth',
                ]),
                actor: $actor,
            );

            return $department;
        });
    }
}
