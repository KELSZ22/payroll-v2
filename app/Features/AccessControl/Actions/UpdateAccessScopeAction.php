<?php

namespace App\Features\AccessControl\Actions;

use App\Features\AccessControl\Models\AccessScopeAssignment;
use App\Features\AuditLogs\Services\AuditLogger;
use App\Models\User;
use App\Shared\Enums\AccessScopeType;
use Illuminate\Support\Facades\DB;

class UpdateAccessScopeAction
{
    public function __construct(private AuditLogger $auditLogger) {}

    /**
     * @param  array{scope_type: string, department_ids?: list<int>, starts_at?: string|null, ends_at?: string|null}  $data
     */
    public function handle(User $actor, AccessScopeAssignment $assignment, array $data): AccessScopeAssignment
    {
        return DB::transaction(function () use ($actor, $assignment, $data): AccessScopeAssignment {
            $oldValues = [
                'scope_type' => $assignment->scope_type->value,
                'department_ids' => $assignment->departments()->pluck('departments.id')->all(),
                'starts_at' => $assignment->starts_at?->toIso8601String(),
                'ends_at' => $assignment->ends_at?->toIso8601String(),
            ];

            $assignment->update([
                'scope_type' => $data['scope_type'],
                'starts_at' => $data['starts_at'] ?? null,
                'ends_at' => $data['ends_at'] ?? null,
            ]);

            $scopeType = AccessScopeType::from($data['scope_type']);
            $departmentIds = $scopeType->requiresDepartments() ? ($data['department_ids'] ?? []) : [];
            $assignment->departments()->sync($departmentIds);

            $this->auditLogger->record(
                action: 'access_scope.updated',
                auditable: $assignment,
                oldValues: $oldValues,
                newValues: [
                    'scope_type' => $assignment->scope_type->value,
                    'department_ids' => $departmentIds,
                    'starts_at' => $assignment->starts_at?->toIso8601String(),
                    'ends_at' => $assignment->ends_at?->toIso8601String(),
                ],
                actor: $actor,
            );

            return $assignment->load(['user', 'departments']);
        });
    }
}
