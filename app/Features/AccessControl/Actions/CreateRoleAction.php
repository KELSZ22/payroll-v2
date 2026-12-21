<?php

namespace App\Features\AccessControl\Actions;

use App\Features\AccessControl\Models\Role;
use App\Features\AccessControl\Services\PrivilegeGuard;
use App\Features\AuditLogs\Services\AuditLogger;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateRoleAction
{
    public function __construct(
        private PrivilegeGuard $privilegeGuard,
        private AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array{name: string, permissions?: list<string>}  $data
     */
    public function handle(User $actor, array $data): Role
    {
        $permissions = $data['permissions'] ?? [];
        $this->privilegeGuard->assertCanGrantPermissions($actor, $permissions);

        return DB::transaction(function () use ($actor, $data, $permissions): Role {
            $role = Role::query()->create([
                'name' => $data['name'],
                'guard_name' => 'web',
            ]);

            if ($permissions !== []) {
                $role->syncPermissions($permissions);
            }

            $this->auditLogger->record(
                action: 'role.created',
                auditable: $role,
                newValues: [
                    'name' => $role->name,
                    'permissions' => $permissions,
                ],
                actor: $actor,
            );

            return $role->load('permissions');
        });
    }
}
