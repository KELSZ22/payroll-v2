<?php

namespace App\Features\Departments\Actions;

use App\Features\AuditLogs\Services\AuditLogger;
use App\Features\Departments\Models\Department;
use App\Features\Departments\Models\DepartmentManager;
use App\Models\User;
use App\Shared\Enums\DepartmentManagerRole;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssignDepartmentManagerAction
{
    public function __construct(private AuditLogger $auditLogger) {}

    /**
     * @param  array{
     *     user_id: int,
     *     role: string,
     *     is_primary?: bool,
     *     starts_on: string,
     *     ends_on?: string|null
     * }  $data
     */
    public function handle(User $actor, Department $department, array $data): DepartmentManager
    {
        $role = DepartmentManagerRole::from($data['role']);

        $alreadyAssigned = $department->managers()
            ->active()
            ->where('user_id', $data['user_id'])
            ->where('role', $role)
            ->exists();

        if ($alreadyAssigned) {
            throw ValidationException::withMessages([
                'user_id' => 'This user already holds that role in the department.',
            ]);
        }

        return DB::transaction(function () use ($actor, $department, $data, $role): DepartmentManager {
            if (($data['is_primary'] ?? false) && $role === DepartmentManagerRole::Manager) {
                $department->managers()
                    ->active()
                    ->where('role', DepartmentManagerRole::Manager)
                    ->update(['is_primary' => false]);
            }

            $manager = $department->managers()->create([
                'user_id' => $data['user_id'],
                'role' => $role,
                'is_primary' => $data['is_primary'] ?? false,
                'starts_on' => $data['starts_on'],
                'ends_on' => $data['ends_on'] ?? null,
            ]);

            $this->auditLogger->record(
                action: 'department.manager_assigned',
                auditable: $department,
                newValues: [
                    'user_id' => $manager->user_id,
                    'role' => $manager->role->value,
                    'is_primary' => $manager->is_primary,
                    'starts_on' => $manager->starts_on->toDateString(),
                    'ends_on' => $manager->ends_on?->toDateString(),
                ],
                actor: $actor,
            );

            return $manager->load('user');
        });
    }
}
