<?php

namespace App\Features\Departments\Services;

use App\Features\Departments\Models\Department;
use App\Shared\Enums\DepartmentStatus;
use Illuminate\Validation\ValidationException;

class DepartmentHierarchyService
{
    public function maxDepth(): int
    {
        return (int) config('departments.max_depth');
    }

    public function resolveParent(?int $parentId): ?Department
    {
        if ($parentId === null) {
            return null;
        }

        return Department::query()->find($parentId);
    }

    public function assertCanPlace(?Department $department, ?Department $parent): void
    {
        if ($parent === null) {
            $this->assertDepthAllowed($department, 0);

            return;
        }

        if ($parent->isArchived()) {
            throw ValidationException::withMessages([
                'parent_id' => 'Departments cannot be placed under an archived parent.',
            ]);
        }

        if ($department !== null && $parent->id === $department->id) {
            throw ValidationException::withMessages([
                'parent_id' => 'A department cannot be its own parent.',
            ]);
        }

        if ($department !== null && $parent->isDescendantOf($department)) {
            throw ValidationException::withMessages([
                'parent_id' => 'A department cannot be moved under one of its descendants.',
            ]);
        }

        $this->assertDepthAllowed($department, $parent->depth + 1);
    }

    public function place(Department $department, ?Department $parent): void
    {
        $depth = $parent === null ? 0 : $parent->depth + 1;
        $path = ($parent === null ? '/' : $parent->path).$department->id.'/';

        $department->forceFill([
            'parent_id' => $parent?->id,
            'depth' => $depth,
            'path' => $path,
        ])->save();

        $this->rebuildDescendantPaths($department);
    }

    public function rebuildDescendantPaths(Department $department): void
    {
        $department->load('children');

        foreach ($department->children as $child) {
            $child->forceFill([
                'depth' => $department->depth + 1,
                'path' => $department->path.$child->id.'/',
            ])->save();

            $this->rebuildDescendantPaths($child);
        }
    }

    public function subtreeHeight(Department $department): int
    {
        $maxDescendantDepth = Department::query()
            ->where('path', 'like', $department->path.'%')
            ->max('depth');

        return ((int) $maxDescendantDepth) - $department->depth;
    }

    private function assertDepthAllowed(?Department $department, int $newDepth): void
    {
        $height = $department === null ? 0 : $this->subtreeHeight($department);

        if (($newDepth + $height) > $this->maxDepth()) {
            throw ValidationException::withMessages([
                'parent_id' => 'This placement would exceed the maximum department depth of '.$this->maxDepth().'.',
            ]);
        }
    }

    public function assertCanArchive(Department $department): void
    {
        $hasActiveChildren = $department->children()
            ->where('status', '!=', DepartmentStatus::Archived)
            ->exists();

        if ($hasActiveChildren) {
            throw ValidationException::withMessages([
                'department' => 'Archive or move child departments before archiving this department.',
            ]);
        }
    }

    public function assertCanRestore(Department $department): void
    {
        $parent = $department->parent;

        if ($parent !== null && $parent->isArchived()) {
            throw ValidationException::withMessages([
                'department' => 'Restore the parent department before restoring this department.',
            ]);
        }
    }
}
