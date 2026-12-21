<?php

namespace App\Features\Approvals\Models;

use App\Models\User;
use App\Shared\Enums\ApprovalVersionStatus;
use Database\Factories\ApprovalWorkflowVersionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $approval_workflow_id
 * @property int $version
 * @property ApprovalVersionStatus $status
 * @property Carbon|null $published_at
 * @property int|null $published_by
 * @property array{prevent_self_approval?: bool, require_separation_of_duties?: bool}|null $settings
 * @property string|null $notes
 * @property-read ApprovalWorkflow $workflow
 */
#[Fillable(['approval_workflow_id', 'version', 'status', 'published_at', 'published_by', 'notes', 'settings'])]
class ApprovalWorkflowVersion extends Model
{
    /** @use HasFactory<ApprovalWorkflowVersionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ApprovalVersionStatus::class,
            'published_at' => 'datetime',
            'settings' => 'array',
        ];
    }

    protected static function newFactory(): ApprovalWorkflowVersionFactory
    {
        return ApprovalWorkflowVersionFactory::new();
    }

    /**
     * @return BelongsTo<ApprovalWorkflow, $this>
     */
    public function workflow(): BelongsTo
    {
        return $this->belongsTo(ApprovalWorkflow::class, 'approval_workflow_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    /**
     * @return HasMany<ApprovalStep, $this>
     */
    public function steps(): HasMany
    {
        return $this->hasMany(ApprovalStep::class)->orderBy('position');
    }

    public function isDraft(): bool
    {
        return $this->status === ApprovalVersionStatus::Draft;
    }

    public function isPublished(): bool
    {
        return $this->status === ApprovalVersionStatus::Published;
    }
}
