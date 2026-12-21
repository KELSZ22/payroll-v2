<?php

namespace App\Features\Approvals\Models;

use App\Shared\Enums\ApprovalCompletionRule;
use App\Shared\Enums\ApprovalStepStatus;
use Database\Factories\ApprovalRequestStepFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $approval_request_id
 * @property int|null $approval_step_id
 * @property string $name
 * @property int $position
 * @property ApprovalCompletionRule $completion_rule
 * @property list<array{field: string, operator: string, value: mixed}>|null $conditions
 * @property int|null $deadline_hours
 * @property string|null $escalate_to_role
 * @property string|null $required_permission
 * @property bool $prevent_self_approval
 * @property list<array{user_id: int, source: string, delegated_from_id: int|null}> $resolved_approvers
 * @property ApprovalStepStatus $status
 * @property Carbon|null $due_at
 * @property Carbon|null $started_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $escalated_at
 * @property-read ApprovalRequest $request
 */
#[Fillable([
    'approval_request_id',
    'approval_step_id',
    'name',
    'position',
    'completion_rule',
    'conditions',
    'deadline_hours',
    'escalate_to_role',
    'required_permission',
    'prevent_self_approval',
    'resolved_approvers',
    'status',
    'due_at',
    'started_at',
    'completed_at',
    'escalated_at',
])]
class ApprovalRequestStep extends Model
{
    /** @use HasFactory<ApprovalRequestStepFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'completion_rule' => ApprovalCompletionRule::class,
            'conditions' => 'array',
            'prevent_self_approval' => 'boolean',
            'resolved_approvers' => 'array',
            'status' => ApprovalStepStatus::class,
            'due_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'escalated_at' => 'datetime',
        ];
    }

    protected static function newFactory(): ApprovalRequestStepFactory
    {
        return ApprovalRequestStepFactory::new();
    }

    /**
     * @return BelongsTo<ApprovalRequest, $this>
     */
    public function request(): BelongsTo
    {
        return $this->belongsTo(ApprovalRequest::class, 'approval_request_id');
    }

    /**
     * @return BelongsTo<ApprovalStep, $this>
     */
    public function definition(): BelongsTo
    {
        return $this->belongsTo(ApprovalStep::class, 'approval_step_id');
    }

    /**
     * @return HasMany<ApprovalDecision, $this>
     */
    public function decisions(): HasMany
    {
        return $this->hasMany(ApprovalDecision::class);
    }

    /**
     * @return list<int>
     */
    public function resolvedApproverIds(): array
    {
        return array_values(array_unique(array_map(
            fn (array $approver): int => (int) $approver['user_id'],
            $this->resolved_approvers ?? [],
        )));
    }

    public function isAssignedTo(int $userId): bool
    {
        return in_array($userId, $this->resolvedApproverIds(), true);
    }
}
