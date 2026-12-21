<?php

namespace App\Features\Approvals\Models;

use App\Features\Departments\Models\Department;
use App\Shared\Enums\ApprovalRequestType;
use App\Shared\Enums\ApprovalVersionStatus;
use Database\Factories\ApprovalWorkflowFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property string $name
 * @property string $code
 * @property ApprovalRequestType $request_type
 * @property int|null $department_id
 * @property string|null $description
 * @property bool $prevent_self_approval
 * @property bool $require_separation_of_duties
 * @property bool $is_active
 * @property-read Department|null $department
 * @property-read ApprovalWorkflowVersion|null $publishedVersion
 * @property-read ApprovalWorkflowVersion|null $draftVersion
 */
#[Fillable([
    'name',
    'code',
    'request_type',
    'department_id',
    'description',
    'prevent_self_approval',
    'require_separation_of_duties',
    'is_active',
])]
class ApprovalWorkflow extends Model
{
    /** @use HasFactory<ApprovalWorkflowFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'request_type' => ApprovalRequestType::class,
            'prevent_self_approval' => 'boolean',
            'require_separation_of_duties' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function newFactory(): ApprovalWorkflowFactory
    {
        return ApprovalWorkflowFactory::new();
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * @return HasMany<ApprovalWorkflowVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(ApprovalWorkflowVersion::class)->orderByDesc('version');
    }

    /**
     * @return HasOne<ApprovalWorkflowVersion, $this>
     */
    public function publishedVersion(): HasOne
    {
        return $this->hasOne(ApprovalWorkflowVersion::class)
            ->ofMany(['version' => 'max'], fn (Builder $query) => $query->where('status', ApprovalVersionStatus::Published));
    }

    /**
     * @return HasOne<ApprovalWorkflowVersion, $this>
     */
    public function draftVersion(): HasOne
    {
        return $this->hasOne(ApprovalWorkflowVersion::class)
            ->ofMany(['version' => 'max'], fn (Builder $query) => $query->where('status', ApprovalVersionStatus::Draft));
    }

    /**
     * @return HasMany<ApprovalRequest, $this>
     */
    public function requests(): HasMany
    {
        return $this->hasMany(ApprovalRequest::class);
    }
}
