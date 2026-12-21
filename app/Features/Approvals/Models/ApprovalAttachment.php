<?php

namespace App\Features\Approvals\Models;

use App\Models\User;
use Database\Factories\ApprovalAttachmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $approval_request_id
 * @property int $uploaded_by
 * @property string $original_name
 * @property string $disk
 * @property string $path
 * @property string|null $mime_type
 * @property int $size
 */
#[Fillable(['approval_request_id', 'uploaded_by', 'original_name', 'disk', 'path', 'mime_type', 'size'])]
class ApprovalAttachment extends Model
{
    /** @use HasFactory<ApprovalAttachmentFactory> */
    use HasFactory;

    protected static function newFactory(): ApprovalAttachmentFactory
    {
        return ApprovalAttachmentFactory::new();
    }

    /**
     * @return BelongsTo<ApprovalRequest, $this>
     */
    public function request(): BelongsTo
    {
        return $this->belongsTo(ApprovalRequest::class, 'approval_request_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
