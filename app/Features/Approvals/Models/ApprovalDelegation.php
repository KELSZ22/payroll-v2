<?php

namespace App\Features\Approvals\Models;

use App\Features\Departments\Models\Department;
use App\Models\User;
use App\Shared\Enums\ApprovalRequestType;
use Database\Factories\ApprovalDelegationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $delegator_id
 * @property int $delegate_id
 * @property ApprovalRequestType|null $request_type
 * @property int|null $department_id
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 * @property string|null $reason
 * @property Carbon|null $revoked_at
 * @property-read User $delegator
 * @property-read User $delegate
 */
#[Fillable([
    'delegator_id',
    'delegate_id',
    'request_type',
    'department_id',
    'starts_at',
    'ends_at',
    'reason',
    'revoked_at',
])]
class ApprovalDelegation extends Model
{
    /** @use HasFactory<ApprovalDelegationFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'request_type' => ApprovalRequestType::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    protected static function newFactory(): ApprovalDelegationFactory
    {
        return ApprovalDelegationFactory::new();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function delegator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delegator_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function delegate(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delegate_id');
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->whereNull('revoked_at')
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>=', now());
    }

    public function isActive(): bool
    {
        return $this->revoked_at === null
            && $this->starts_at->lte(now())
            && $this->ends_at->gte(now());
    }
}
