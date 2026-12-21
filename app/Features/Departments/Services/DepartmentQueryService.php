<?php

namespace App\Features\Departments\Services;

use App\Features\AccessControl\Services\AccessScopeService;
use App\Features\Departments\Models\Department;
use App\Models\User;
use App\Shared\Enums\DepartmentStatus;
use Illuminate\Support\Collection;

class DepartmentQueryService
{
    public function __construct(private AccessScopeService $accessScopeService) {}

    /**
     * @return Collection<int, Department>
     */
    public function visibleDepartments(User $user, bool $includeArchived = true): Collection
    {
        $departmentIds = $this->accessScopeService->departmentIdsFor($user);

        $query = Department::query()
            ->with(['parent:id,name,code'])
            ->withCount([
                'children',
                'assignments as active_members_count' => fn ($query) => $query->active(),
                'managers as active_managers_count' => fn ($query) => $query->active(),
            ])
            ->orderBy('path')
            ->orderBy('sort_order')
            ->orderBy('name');

        if (! $includeArchived) {
            $query->notArchived();
        }

        if ($departmentIds !== null) {
            $query->whereIn('id', $departmentIds === [] ? [0] : $departmentIds);
        }

        return $query->get();
    }

    /**
     * @param  Collection<int, Department>  $departments
     * @return list<array<string, mixed>>
     */
    public function tree(Collection $departments): array
    {
        $grouped = $departments->groupBy(fn (Department $department): string => (string) ($department->parent_id ?? 'root'));
        $visibleIds = $departments->pluck('id')->all();

        $roots = $departments->filter(function (Department $department) use ($visibleIds): bool {
            return $department->parent_id === null || ! in_array($department->parent_id, $visibleIds, true);
        })->values();

        return array_values(
            $roots
                ->map(fn (Department $department): array => $this->node($department, $grouped))
                ->all(),
        );
    }

    /**
     * @return list<array{id: int, name: string, code: string, depth: int}>
     */
    public function parentOptions(User $user, ?Department $excluding = null): array
    {
        return array_values($this->visibleDepartments($user, includeArchived: false)
            ->filter(function (Department $department) use ($excluding): bool {
                if ($department->status === DepartmentStatus::Archived) {
                    return false;
                }

                if ($excluding === null) {
                    return true;
                }

                return $department->id !== $excluding->id && ! $department->isDescendantOf($excluding);
            })
            ->map(fn (Department $department): array => [
                'id' => $department->id,
                'name' => $department->name,
                'code' => $department->code,
                'depth' => $department->depth,
            ])
            ->all());
    }

    /**
     * @param  Collection<string, Collection<int, Department>>  $grouped
     * @return array<string, mixed>
     */
    private function node(Department $department, Collection $grouped): array
    {
        $children = $grouped->get((string) $department->id, collect());

        return [
            'id' => $department->id,
            'name' => $department->name,
            'code' => $department->code,
            'status' => $department->status->value,
            'depth' => $department->depth,
            'children_count' => $department->children_count,
            'active_members_count' => $department->active_members_count,
            'children' => $children
                ->map(fn (Department $child): array => $this->node($child, $grouped))
                ->values()
                ->all(),
        ];
    }
}
