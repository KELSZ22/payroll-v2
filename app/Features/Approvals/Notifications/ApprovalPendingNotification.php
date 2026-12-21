<?php

namespace App\Features\Approvals\Notifications;

use App\Features\Approvals\Models\ApprovalRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ApprovalPendingNotification extends Notification
{
    use Queueable;

    public function __construct(public ApprovalRequest $approvalRequest) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'approval_request_id' => $this->approvalRequest->id,
            'title' => $this->approvalRequest->title,
            'request_type' => $this->approvalRequest->request_type->value,
            'status' => $this->approvalRequest->status->value,
        ];
    }
}
