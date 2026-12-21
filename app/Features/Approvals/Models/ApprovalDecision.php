<?php

namespace App\Features\Approvals\Models;

use App\Models\User;
use App\Shared\Enums\ApprovalDecisionType;
use Database\Factories\ApprovalDecisionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $approval_request_id
 * @property int $approval_request_step_id
 * @property int $actor_id
 * @property int|null $on_behalf_of_id
 * @property ApprovalDecisionType $decision
 * @property string|null $comment
 * @property string|null $idempotency_key
 * @property-read User $actor
 * @property-read User|null $onBehalfOf
 */
#[Fillable([
    'approval_request_id',
    'approval_request_step_id',
    'actor_id',
    'on_behalf_of_id',
    'decision',
    'comment',
    'idempotency_key',
])]
class ApprovalDecision extends Model
{
    /** @use HasFactory<ApprovalDecisionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'decision' => ApprovalDecisionType::class,
        ];
    }

    protected static function newFactory(): ApprovalDecisionFactory
    {
        return ApprovalDecisionFactory::new();
    }

    /**
     * @return BelongsTo<ApprovalRequest, $this>
     */
    public function request(): BelongsTo
    {
        return $this->belongsTo(ApprovalRequest::class, 'approval_request_id');
    }

    /**
     * @return BelongsTo<ApprovalRequestStep, $this>
     */
    public function step(): BelongsTo
    {
        return $this->belongsTo(ApprovalRequestStep::class, 'approval_request_step_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function onBehalfOf(): BelongsTo
    {
        return $this->belongsTo(User::class, 'on_behalf_of_id');
    }
}
