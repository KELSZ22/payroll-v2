<?php

namespace App\Features\Approvals\Models;

use App\Features\Departments\Models\Department;
use App\Models\User;
use App\Shared\Enums\ApprovalRequestStatus;
use App\Shared\Enums\ApprovalRequestType;
use Database\Factories\ApprovalRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $approval_workflow_id
 * @property int $approval_workflow_version_id
 * @property int $requester_id
 * @property int|null $department_id
 * @property int|null $resubmitted_from_id
 * @property ApprovalRequestType $request_type
 * @property string $title
 * @property string|null $summary
 * @property string|null $amount
 * @property array<string, mixed>|null $payload
 * @property array<string, mixed> $workflow_snapshot
 * @property ApprovalRequestStatus $status
 * @property int|null $current_position
 * @property Carbon|null $submitted_at
 * @property Carbon|null $completed_at
 * @property-read User $requester
 * @property-read Department|null $department
 * @property-read ApprovalWorkflow $workflow
 * @property-read ApprovalWorkflowVersion $workflowVersion
 */
#[Fillable([
    'approval_workflow_id',
    'approval_workflow_version_id',
    'requester_id',
    'department_id',
    'resubmitted_from_id',
    'request_type',
    'title',
    'summary',
    'amount',
    'payload',
    'workflow_snapshot',
    'status',
    'current_position',
    'submitted_at',
    'completed_at',
])]
class ApprovalRequest extends Model
{
    /** @use HasFactory<ApprovalRequestFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'request_type' => ApprovalRequestType::class,
            'status' => ApprovalRequestStatus::class,
            'payload' => 'array',
            'workflow_snapshot' => 'array',
            'amount' => 'decimal:2',
            'submitted_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    protected static function newFactory(): ApprovalRequestFactory
    {
        return ApprovalRequestFactory::new();
    }

    /**
     * @return BelongsTo<ApprovalWorkflow, $this>
     */
    public function workflow(): BelongsTo
    {
        return $this->belongsTo(ApprovalWorkflow::class, 'approval_workflow_id');
    }

    /**
     * @return BelongsTo<ApprovalWorkflowVersion, $this>
     */
    public function workflowVersion(): BelongsTo
    {
        return $this->belongsTo(ApprovalWorkflowVersion::class, 'approval_workflow_version_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * @return BelongsTo<self, $this>
     */
    public function resubmittedFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'resubmitted_from_id');
    }

    /**
     * @return HasMany<ApprovalRequestStep, $this>
     */
    public function steps(): HasMany
    {
        return $this->hasMany(ApprovalRequestStep::class)->orderBy('position');
    }

    /**
     * @return HasMany<ApprovalDecision, $this>
     */
    public function decisions(): HasMany
    {
        return $this->hasMany(ApprovalDecision::class)->orderBy('id');
    }

    /**
     * @return HasMany<ApprovalAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(ApprovalAttachment::class);
    }

    public function currentStep(): ?ApprovalRequestStep
    {
        if ($this->current_position === null) {
            return null;
        }

        return $this->steps->firstWhere('position', $this->current_position)
            ?? $this->steps()->where('position', $this->current_position)->first();
    }

    public function isPending(): bool
    {
        return $this->status === ApprovalRequestStatus::Pending;
    }
}
