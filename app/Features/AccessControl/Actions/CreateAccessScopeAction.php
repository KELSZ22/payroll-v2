<?php

namespace App\Features\AccessControl\Actions;

use App\Features\AccessControl\Models\AccessScopeAssignment;
use App\Features\AuditLogs\Services\AuditLogger;
use App\Models\User;
use App\Shared\Enums\AccessScopeType;
use Illuminate\Support\Facades\DB;

class CreateAccessScopeAction
{
    public function __construct(private AuditLogger $auditLogger) {}

    /**
     * @param  array{user_id: int, scope_type: string, department_ids?: list<int>, starts_at?: string|null, ends_at?: string|null}  $data
     */
    public function handle(User $actor, array $data): AccessScopeAssignment
    {
        return DB::transaction(function () use ($actor, $data): AccessScopeAssignment {
            $assignment = AccessScopeAssignment::query()->create([
                'user_id' => $data['user_id'],
                'scope_type' => $data['scope_type'],
                'starts_at' => $data['starts_at'] ?? null,
                'ends_at' => $data['ends_at'] ?? null,
            ]);

            $departmentIds = $data['department_ids'] ?? [];
            $scopeType = AccessScopeType::from($data['scope_type']);

            if ($scopeType->requiresDepartments()) {
                $assignment->departments()->sync($departmentIds);
            }

            $this->auditLogger->record(
                action: 'access_scope.created',
                auditable: $assignment,
                newValues: [
                    'user_id' => $assignment->user_id,
                    'scope_type' => $assignment->scope_type->value,
                    'department_ids' => $departmentIds,
                ],
                actor: $actor,
            );

            return $assignment->load(['user', 'departments']);
        });
    }
}
