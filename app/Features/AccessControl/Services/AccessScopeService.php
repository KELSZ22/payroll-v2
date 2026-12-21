<?php

namespace App\Features\AccessControl\Services;

use App\Features\AccessControl\Models\AccessScopeAssignment;
use App\Features\Departments\Models\Department;
use App\Models\User;
use App\Shared\Enums\AccessScopeType;
use App\Shared\Support\PermissionCatalog;
use Illuminate\Support\Collection;

class AccessScopeService
{
    public function currentAssignment(User $user): ?AccessScopeAssignment
    {
        return $user->accessScopeAssignments()
            ->with('departments')
            ->active()
            ->latest('id')
            ->first();
    }

    public function scopeType(User $user): AccessScopeType
    {
        $assignment = $this->currentAssignment($user);

        if ($assignment !== null) {
            return $assignment->scope_type;
        }

        return $this->defaultScopeType($user);
    }

    public function canAccessDepartment(User $user, Department $department): bool
    {
        $departmentIds = $this->departmentIdsFor($user);

        if ($departmentIds === null) {
            return true;
        }

        return in_array($department->id, $departmentIds, true);
    }

    /**
     * Null means unrestricted department access. An empty list means no department records.
     *
     * @return list<int>|null
     */
    public function departmentIdsFor(User $user): ?array
    {
        $assignment = $this->currentAssignment($user);
        $scope = $assignment === null ? $this->defaultScopeType($user) : $assignment->scope_type;

        return match ($scope) {
            AccessScopeType::AllDepartments => null,
            AccessScopeType::OwnRecords, AccessScopeType::OwnTeam => [],
            AccessScopeType::AssignedDepartments, AccessScopeType::SpecificDepartments => $this->assignedDepartmentIds($assignment),
            AccessScopeType::AssignedAndDescendants => $this->assignedDepartmentIdsWithDescendants($assignment),
        };
    }

    /**
     * @return list<int>
     */
    private function assignedDepartmentIds(?AccessScopeAssignment $assignment): array
    {
        if ($assignment === null) {
            return [];
        }

        return array_values($assignment->departments->pluck('id')->map(fn (mixed $id): int => (int) $id)->all());
    }

    /**
     * @return list<int>
     */
    private function assignedDepartmentIdsWithDescendants(?AccessScopeAssignment $assignment): array
    {
        $assignedIds = $this->assignedDepartmentIds($assignment);

        if ($assignedIds === []) {
            return [];
        }

        $paths = Department::query()
            ->whereIn('id', $assignedIds)
            ->pluck('path');

        return array_values(
            Department::query()
                ->where(function ($query) use ($assignedIds, $paths): void {
                    $query->whereIn('id', $assignedIds);

                    foreach ($paths as $path) {
                        $query->orWhere('path', 'like', $path.'%');
                    }
                })
                ->pluck('id')
                ->map(fn (mixed $id): int => (int) $id)
                ->unique()
                ->values()
                ->all(),
        );
    }

    /**
     * @return Collection<int, Department>
     */
    public function departmentsFor(User $user): Collection
    {
        $departmentIds = $this->departmentIdsFor($user);

        $query = Department::query()->orderBy('path')->orderBy('id');

        if ($departmentIds !== null) {
            $query->whereIn('id', $departmentIds === [] ? [0] : $departmentIds);
        }

        return $query->get();
    }

    private function defaultScopeType(User $user): AccessScopeType
    {
        $roleScopes = PermissionCatalog::roleScopes();
        $matched = [];

        foreach ($user->getRoleNames() as $roleName) {
            $scope = $roleScopes[(string) $roleName] ?? null;

            if ($scope instanceof AccessScopeType) {
                $matched[] = $scope;
            }
        }

        if ($matched === []) {
            return AccessScopeType::OwnRecords;
        }

        usort(
            $matched,
            fn (AccessScopeType $left, AccessScopeType $right): int => $this->scopeRank($right) <=> $this->scopeRank($left),
        );

        return $matched[0];
    }

    private function scopeRank(AccessScopeType $scope): int
    {
        return match ($scope) {
            AccessScopeType::AllDepartments => 5,
            AccessScopeType::AssignedAndDescendants => 4,
            AccessScopeType::AssignedDepartments, AccessScopeType::SpecificDepartments => 3,
            AccessScopeType::OwnTeam => 2,
            AccessScopeType::OwnRecords => 1,
        };
    }
}
