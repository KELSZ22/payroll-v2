<?php

namespace App\Features\AccessControl\Actions;

use App\Features\AccessControl\Models\Role;
use App\Features\AccessControl\Services\PrivilegeGuard;
use App\Features\AuditLogs\Services\AuditLogger;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UpdateRoleAction
{
    public function __construct(
        private PrivilegeGuard $privilegeGuard,
        private AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array{name: string}  $data
     */
    public function handle(User $actor, Role $role, array $data): Role
    {
        $this->privilegeGuard->assertCanModifyRole($role);

        return DB::transaction(function () use ($actor, $role, $data): Role {
            $oldName = $role->name;

            $role->update([
                'name' => $data['name'],
            ]);

            $this->auditLogger->record(
                action: 'role.updated',
                auditable: $role,
                oldValues: ['name' => $oldName],
                newValues: ['name' => $role->name],
                actor: $actor,
            );

            return $role->refresh();
        });
    }
}
