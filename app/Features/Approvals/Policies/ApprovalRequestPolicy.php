<?php

namespace App\Features\Approvals\Policies;

use App\Features\Approvals\Models\ApprovalRequest;
use App\Features\Approvals\Services\ApprovalQueryService;
use App\Models\User;
use App\Shared\Enums\ApprovalRequestStatus;

class ApprovalRequestPolicy
{
    public function __construct(private ApprovalQueryService $approvalQueryService) {}

    public function viewAny(User $user): bool
    {
        return $user->can('approvals.view') || $user->can('approvals.create');
    }

    public function view(User $user, ApprovalRequest $approvalRequest): bool
    {
        return $this->approvalQueryService->userCanView($user, $approvalRequest);
    }

    public function create(User $user): bool
    {
        return $user->can('approvals.create');
    }

    public function approve(User $user, ApprovalRequest $approvalRequest): bool
    {
        return $user->can('approvals.approve')
            && $approvalRequest->status === ApprovalRequestStatus::Pending
            && $this->approvalQueryService->userIsCurrentApprover($user, $approvalRequest);
    }

    public function reject(User $user, ApprovalRequest $approvalRequest): bool
    {
        return $user->can('approvals.reject')
            && $approvalRequest->status === ApprovalRequestStatus::Pending
            && $this->approvalQueryService->userIsCurrentApprover($user, $approvalRequest);
    }

    public function resubmit(User $user, ApprovalRequest $approvalRequest): bool
    {
        return $user->can('approvals.create')
            && $approvalRequest->requester_id === $user->id
            && $approvalRequest->status === ApprovalRequestStatus::Rejected;
    }
}
