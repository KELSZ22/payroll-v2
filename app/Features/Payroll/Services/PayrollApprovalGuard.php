<?php

namespace App\Features\Payroll\Services;

use App\Features\Approvals\Models\ApprovalRequest;
use App\Features\Approvals\Models\ApprovalRequestStep;
use App\Features\Approvals\Services\ApproverResolver;
use App\Features\Payroll\Models\PayrollRun;
use App\Models\User;
use App\Shared\Support\WorkforceScope;
use Illuminate\Validation\ValidationException;

class PayrollApprovalGuard
{
    public function __construct(private WorkforceScope $scope, private ApproverResolver $approvers) {}

    public function ensureCanDecide(User $actor, ApprovalRequest $request, ApprovalRequestStep $step): void
    {
        $run = PayrollRun::query()->where('approval_request_id', $request->id)->first();
        if ($run === null) {
            return;
        }
        $submitters = $run->approvalAttempts()->pluck('requester_id')->all();
        $principals = collect($step->resolved_approvers ?? [])->filter(fn (array $assignment): bool => (int) $assignment['user_id'] === $actor->id)
            ->pluck('delegated_from_id')->filter()->all();
        $delegation = $this->approvers->activeDelegationFor($actor, $request, $step->resolved_approvers ?? []);
        if ($delegation !== null) {
            $principals[] = $delegation->delegator_id;
        }
        if ($run->status !== 'pending' || ! $this->scope->department($actor, $run->department_id)
            || in_array($actor->id, $submitters, true) || array_intersect($principals, $submitters) !== []
            || in_array($actor->id, [$run->prepared_by, $run->calculated_by, $run->submitted_by], true)
            || $run->adjustments()->whereIn('created_by', [$actor->id, ...$principals])->exists()
            || in_array($run->calculated_by, $principals, true) || in_array($run->prepared_by, $principals, true) || in_array($run->submitted_by, $principals, true)) {
            throw ValidationException::withMessages(['request' => 'Payroll decisions require an independent approver with access to this department.']);
        }
    }
}
