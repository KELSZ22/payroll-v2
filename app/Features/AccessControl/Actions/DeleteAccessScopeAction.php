<?php

namespace App\Features\AccessControl\Actions;

use App\Features\AccessControl\Models\AccessScopeAssignment;
use App\Features\AuditLogs\Services\AuditLogger;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DeleteAccessScopeAction
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function handle(User $actor, AccessScopeAssignment $assignment): void
    {
        DB::transaction(function () use ($actor, $assignment): void {
            $snapshot = [
                'user_id' => $assignment->user_id,
                'scope_type' => $assignment->scope_type->value,
                'department_ids' => $assignment->departments()->pluck('departments.id')->all(),
            ];

            $assignment->delete();

            $this->auditLogger->record(
                action: 'access_scope.deleted',
                auditable: $assignment,
                oldValues: $snapshot,
                actor: $actor,
            );
        });
    }
}
