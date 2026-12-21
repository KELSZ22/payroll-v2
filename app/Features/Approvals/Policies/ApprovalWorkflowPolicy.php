<?php

namespace App\Features\Approvals\Policies;

use App\Features\Approvals\Models\ApprovalWorkflow;
use App\Models\User;

class ApprovalWorkflowPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('approvals.manage-workflows') || $user->can('approvals.view');
    }

    public function view(User $user, ApprovalWorkflow $approvalWorkflow): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can('approvals.manage-workflows');
    }

    public function update(User $user, ApprovalWorkflow $approvalWorkflow): bool
    {
        return $user->can('approvals.manage-workflows');
    }

    public function publish(User $user, ApprovalWorkflow $approvalWorkflow): bool
    {
        return $user->can('approvals.manage-workflows');
    }

    public function disable(User $user, ApprovalWorkflow $approvalWorkflow): bool
    {
        return $user->can('approvals.manage-workflows');
    }
}
