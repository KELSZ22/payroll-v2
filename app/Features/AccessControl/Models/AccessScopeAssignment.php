<?php

namespace App\Features\AccessControl\Models;

use App\Features\Departments\Models\Department;
use App\Models\User;
use App\Shared\Enums\AccessScopeType;
use Database\Factories\AccessScopeAssignmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property AccessScopeType $scope_type
 * @property Carbon|null $starts_at
 * @property Carbon|null $ends_at
 * @property-read User $user
 * @property-read Collection<int, Department> $departments
 */
#[Fillable(['user_id', 'scope_type', 'starts_at', 'ends_at'])]
class AccessScopeAssignment extends Model
{
    /** @use HasFactory<AccessScopeAssignmentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scope_type' => AccessScopeType::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    protected static function newFactory(): AccessScopeAssignmentFactory
    {
        return AccessScopeAssignmentFactory::new();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsToMany<Department, $this>
     */
    public function departments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class, 'access_scope_assignment_department')
            ->withTimestamps();
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->where(function (Builder $query): void {
                $query->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->where(function (Builder $query): void {
                $query->whereNull('ends_at')->orWhere('ends_at', '>=', now());
            });
    }

    public function isActive(): bool
    {
        $starts = $this->starts_at === null || $this->starts_at->lte(now());
        $ends = $this->ends_at === null || $this->ends_at->gte(now());

        return $starts && $ends;
    }
}
