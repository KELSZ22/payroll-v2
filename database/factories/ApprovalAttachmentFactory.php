<?php

namespace Database\Factories;

use App\Features\Approvals\Models\ApprovalAttachment;
use App\Features\Approvals\Models\ApprovalRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApprovalAttachment>
 */
class ApprovalAttachmentFactory extends Factory
{
    protected $model = ApprovalAttachment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'approval_request_id' => ApprovalRequest::factory(),
            'uploaded_by' => User::factory(),
            'original_name' => 'supporting-document.pdf',
            'disk' => 'local',
            'path' => 'approval-attachments/supporting-document.pdf',
            'mime_type' => 'application/pdf',
            'size' => 1024,
        ];
    }
}
