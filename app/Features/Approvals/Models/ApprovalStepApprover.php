<?php

namespace App\Features\Approvals\Models;

use App\Models\User;
use App\Shared\Enums\ApprovalApproverType;
use Database\Factories\ApprovalStepApproverFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $approval_step_id
 * @property ApprovalApproverType $approver_type
 * @property int|null $user_id
 * @property string|null $role_name
 * @property-read User|null $user
 */
#[Fillable(['approval_step_id', 'approver_type', 'user_id', 'role_name'])]
class ApprovalStepApprover extends Model
{
    /** @use HasFactory<ApprovalStepApproverFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'approver_type' => ApprovalApproverType::class,
        ];
    }

    protected static function newFactory(): ApprovalStepApproverFactory
    {
        return ApprovalStepApproverFactory::new();
    }

    /**
     * @return BelongsTo<ApprovalStep, $this>
     */
    public function step(): BelongsTo
    {
        return $this->belongsTo(ApprovalStep::class, 'approval_step_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
