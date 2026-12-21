<?php

namespace App\Features\Approvals\Policies;

use App\Features\Approvals\Models\ApprovalDelegation;
use App\Models\User;

class ApprovalDelegationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('approvals.delegate') || $user->can('approvals.view');
    }

    public function create(User $user): bool
    {
        return $user->can('approvals.delegate');
    }

    public function delete(User $user, ApprovalDelegation $approvalDelegation): bool
    {
        return $user->can('approvals.delegate')
            && ($approvalDelegation->delegator_id === $user->id || $user->can('approvals.manage-workflows'));
    }
}
