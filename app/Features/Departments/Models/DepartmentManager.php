<?php

namespace App\Features\Departments\Models;

use App\Models\User;
use App\Shared\Enums\DepartmentManagerRole;
use Database\Factories\DepartmentManagerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $department_id
 * @property int $user_id
 * @property DepartmentManagerRole $role
 * @property bool $is_primary
 * @property Carbon $starts_on
 * @property Carbon|null $ends_on
 * @property-read Department $department
 * @property-read User $user
 */
#[Fillable(['department_id', 'user_id', 'role', 'is_primary', 'starts_on', 'ends_on'])]
class DepartmentManager extends Model
{
    /** @use HasFactory<DepartmentManagerFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => DepartmentManagerRole::class,
            'is_primary' => 'boolean',
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    protected static function newFactory(): DepartmentManagerFactory
    {
        return DepartmentManagerFactory::new();
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->whereDate('starts_on', '<=', now())
            ->where(function (Builder $query): void {
                $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', now());
            });
    }
}
