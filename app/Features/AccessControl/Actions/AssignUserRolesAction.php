<?php

namespace App\Features\AccessControl\Actions;

use App\Features\AccessControl\Models\AccessScopeAssignment;
use App\Features\AccessControl\Services\PrivilegeGuard;
use App\Features\AuditLogs\Services\AuditLogger;
use App\Models\User;
use App\Shared\Support\PermissionCatalog;
use Illuminate\Support\Facades\DB;

class AssignUserRolesAction
{
    public function __construct(
        private PrivilegeGuard $privilegeGuard,
        private AuditLogger $auditLogger,
    ) {}

    /**
     * @param  list<string>  $roleNames
     */
    public function handle(User $actor, User $user, array $roleNames): User
    {
        $this->privilegeGuard->assertCanAssignRoles($actor, $roleNames);

        $currentRoles = $user->getRoleNames()->all();
        $removed = array_values(array_diff($currentRoles, $roleNames));
        $this->privilegeGuard->assertCanAssignRoles($actor, $removed);

        return DB::transaction(function () use ($actor, $user, $roleNames, $currentRoles): User {
            $user->syncRoles($roleNames);

            if ($user->accessScopeAssignments()->doesntExist() && $roleNames !== []) {
                $defaultScope = PermissionCatalog::roleScopes()[$roleNames[0]] ?? null;

                if ($defaultScope !== null) {
                    AccessScopeAssignment::query()->create([
                        'user_id' => $user->id,
                        'scope_type' => $defaultScope,
                    ]);
                }
            }

            $this->auditLogger->record(
                action: 'user.roles_synced',
                auditable: $user,
                oldValues: ['roles' => $currentRoles],
                newValues: ['roles' => $roleNames],
                actor: $actor,
            );

            return $user->refresh();
        });
    }
}
