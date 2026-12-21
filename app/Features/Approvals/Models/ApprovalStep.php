<?php

namespace App\Features\Approvals\Models;

use App\Shared\Enums\ApprovalCompletionRule;
use Database\Factories\ApprovalStepFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $approval_workflow_version_id
 * @property string $name
 * @property int $position
 * @property ApprovalCompletionRule $completion_rule
 * @property list<array{field: string, operator: string, value: mixed}>|null $conditions
 * @property int|null $deadline_hours
 * @property string|null $escalate_to_role
 * @property string|null $required_permission
 * @property bool $prevent_self_approval
 * @property-read ApprovalWorkflowVersion $version
 */
#[Fillable([
    'approval_workflow_version_id',
    'name',
    'position',
    'completion_rule',
    'conditions',
    'deadline_hours',
    'escalate_to_role',
    'required_permission',
    'prevent_self_approval',
])]
class ApprovalStep extends Model
{
    /** @use HasFactory<ApprovalStepFactory> */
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
        ];
    }

    protected static function newFactory(): ApprovalStepFactory
    {
        return ApprovalStepFactory::new();
    }

    /**
     * @return BelongsTo<ApprovalWorkflowVersion, $this>
     */
    public function version(): BelongsTo
    {
        return $this->belongsTo(ApprovalWorkflowVersion::class, 'approval_workflow_version_id');
    }

    /**
     * @return HasMany<ApprovalStepApprover, $this>
     */
    public function approvers(): HasMany
    {
        return $this->hasMany(ApprovalStepApprover::class);
    }
}
