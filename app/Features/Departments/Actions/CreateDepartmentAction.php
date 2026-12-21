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

class CreateDepartmentAction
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
    public function handle(User $actor, array $data): Department
    {
        $parent = $this->hierarchy->resolveParent($data['parent_id'] ?? null);

        if (($data['parent_id'] ?? null) !== null && $parent === null) {
            throw ValidationException::withMessages([
                'parent_id' => 'The selected parent department is invalid.',
            ]);
        }

        if ($parent !== null && ! $this->accessScopeService->canAccessDepartment($actor, $parent)) {
            throw ValidationException::withMessages([
                'parent_id' => 'You cannot create a department under a parent outside your access scope.',
            ]);
        }

        $this->hierarchy->assertCanPlace(null, $parent);

        return DB::transaction(function () use ($actor, $data, $parent): Department {
            $department = Department::query()->create([
                'parent_id' => $parent?->id,
                'name' => $data['name'],
                'code' => $data['code'],
                'description' => $data['description'] ?? null,
                'status' => DepartmentStatus::from($data['status'] ?? DepartmentStatus::Active->value),
                'requires_payroll_approval' => $data['requires_payroll_approval'] ?? true,
                'depth' => 0,
                'path' => '',
                'sort_order' => $data['sort_order'] ?? 0,
            ]);

            $this->hierarchy->place($department, $parent);

            $this->auditLogger->record(
                action: 'department.created',
                auditable: $department,
                newValues: $department->only(['name', 'code', 'parent_id', 'status', 'path', 'depth']),
                actor: $actor,
            );

            return $department->refresh();
        });
    }
}
