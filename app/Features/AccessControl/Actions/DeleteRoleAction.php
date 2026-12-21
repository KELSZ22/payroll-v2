<?php

namespace App\Features\AccessControl\Actions;

use App\Features\AccessControl\Models\Role;
use App\Features\AccessControl\Services\PrivilegeGuard;
use App\Features\AuditLogs\Services\AuditLogger;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DeleteRoleAction
{
    public function __construct(
        private PrivilegeGuard $privilegeGuard,
        private AuditLogger $auditLogger,
    ) {}

    public function handle(User $actor, Role $role): void
    {
        $this->privilegeGuard->assertCanModifyRole($role);

        DB::transaction(function () use ($actor, $role): void {
            $snapshot = [
                'name' => $role->name,
                'permissions' => $role->permissions->pluck('name')->all(),
            ];

            $role->delete();

            $this->auditLogger->record(
                action: 'role.deleted',
                auditable: $role,
                oldValues: $snapshot,
                actor: $actor,
            );
        });
    }
}
