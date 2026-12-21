<?php

namespace App\Features\AccessControl\Actions;

use App\Features\AccessControl\Models\Role;
use App\Features\AccessControl\Services\PrivilegeGuard;
use App\Features\AuditLogs\Services\AuditLogger;
use App\Models\User;
use App\Shared\Enums\SystemRole;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class SyncRolePermissionsAction
{
    public function __construct(
        private PrivilegeGuard $privilegeGuard,
        private AuditLogger $auditLogger,
    ) {}

    /**
     * @param  list<string>  $permissions
     */
    public function handle(User $actor, Role $role, array $permissions): Role
    {
        if ($role->name === SystemRole::SystemAdministrator->value) {
            throw new AuthorizationException('Permissions for the System Administrator role cannot be reduced.');
        }

        $this->privilegeGuard->assertCanGrantPermissions($actor, $permissions);

        $currentPermissions = $role->permissions->pluck('name')->all();
        $removed = array_values(array_diff($currentPermissions, $permissions));
        $this->privilegeGuard->assertCanGrantPermissions($actor, $removed);

        return DB::transaction(function () use ($actor, $role, $permissions, $currentPermissions): Role {
            $role->syncPermissions($permissions);

            $this->auditLogger->record(
                action: 'role.permissions_synced',
                auditable: $role,
                oldValues: ['permissions' => $currentPermissions],
                newValues: ['permissions' => $permissions],
                actor: $actor,
            );

            return $role->load('permissions');
        });
    }
}
