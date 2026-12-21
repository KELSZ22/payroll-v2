<?php

namespace App\Features\Departments\Models;

use App\Features\Employees\Models\Employee;
use App\Shared\Enums\DepartmentStatus;
use Database\Factories\DepartmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $parent_id
 * @property string $name
 * @property string $code
 * @property string|null $description
 * @property DepartmentStatus $status
 * @property bool $requires_payroll_approval
 * @property int $depth
 * @property string $path
 * @property int $sort_order
 * @property Carbon|null $archived_at
 * @property int|null $children_count
 * @property int|null $active_members_count
 * @property int|null $active_managers_count
 */
#[Fillable([
    'parent_id',
    'name',
    'code',
    'description',
    'status',
    'requires_payroll_approval',
    'depth',
    'path',
    'sort_order',
    'archived_at',
])]
class Department extends Model
{
    /** @use HasFactory<DepartmentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => DepartmentStatus::class,
            'requires_payroll_approval' => 'boolean',
            'archived_at' => 'datetime',
        ];
    }

    protected static function newFactory(): DepartmentFactory
    {
        return DepartmentFactory::new();
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<Department, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('name');
    }

    /**
     * @return HasMany<DepartmentManager, $this>
     */
    public function managers(): HasMany
    {
        return $this->hasMany(DepartmentManager::class);
    }

    /**
     * @return HasMany<DepartmentAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(DepartmentAssignment::class);
    }

    /**
     * @return BelongsToMany<Employee, $this>
     */
    public function employees(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class, 'department_assignments')
            ->withPivot(['assignment_type', 'starts_on', 'ends_on'])
            ->withTimestamps();
    }

    /**
     * @return HasMany<DepartmentBudget, $this>
     */
    public function budgets(): HasMany
    {
        return $this->hasMany(DepartmentBudget::class)->orderByDesc('fiscal_year');
    }

    /**
     * @return HasMany<DepartmentTransfer, $this>
     */
    public function outgoingTransfers(): HasMany
    {
        return $this->hasMany(DepartmentTransfer::class, 'from_department_id');
    }

    /**
     * @return HasMany<DepartmentTransfer, $this>
     */
    public function incomingTransfers(): HasMany
    {
        return $this->hasMany(DepartmentTransfer::class, 'to_department_id');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeNotArchived(Builder $query): Builder
    {
        return $query->where('status', '!=', DepartmentStatus::Archived);
    }

    public function isActive(): bool
    {
        return $this->status === DepartmentStatus::Active;
    }

    public function isArchived(): bool
    {
        return $this->status === DepartmentStatus::Archived;
    }

    public function isDescendantOf(self $department): bool
    {
        return $this->id !== $department->id
            && str_starts_with($this->path, $department->path);
    }
}
