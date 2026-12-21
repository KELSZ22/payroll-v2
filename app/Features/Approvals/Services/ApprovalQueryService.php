<?php

namespace App\Features\Approvals\Services;

use App\Features\AccessControl\Services\AccessScopeService;
use App\Features\Approvals\Models\ApprovalDelegation;
use App\Features\Approvals\Models\ApprovalRequest;
use App\Features\Approvals\Models\ApprovalRequestStep;
use App\Models\User;
use App\Shared\Enums\AccessScopeType;
use App\Shared\Enums\ApprovalRequestStatus;
use App\Shared\Enums\ApprovalStepStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ApprovalQueryService
{
    public function __construct(
        private AccessScopeService $accessScopeService,
        private ApproverResolver $approverResolver,
    ) {}

    /**
     * @return LengthAwarePaginator<int, ApprovalRequest>
     */
    public function mine(User $user): LengthAwarePaginator
    {
        return ApprovalRequest::query()
            ->with(['department:id,name,code', 'workflow:id,name,code'])
            ->where('requester_id', $user->id)
            ->latest('id')
            ->paginate(15);
    }

    /**
     * @return LengthAwarePaginator<int, ApprovalRequest>
     */
    public function pendingFor(User $user): LengthAwarePaginator
    {
        $requests = $this->visibleTo($user)
            ->with(['department:id,name,code', 'requester:id,name', 'workflow:id,name,code', 'steps'])
            ->where('status', ApprovalRequestStatus::Pending)
            ->latest('id')
            ->get()
            ->filter(fn (ApprovalRequest $approvalRequest): bool => $this->userIsCurrentApprover($user, $approvalRequest))
            ->values();

        return $this->paginate($requests);
    }

    /**
     * @return LengthAwarePaginator<int, ApprovalRequest>
     */
    public function history(User $user): LengthAwarePaginator
    {
        return $this->visibleTo($user)
            ->with(['department:id,name,code', 'requester:id,name', 'workflow:id,name,code'])
            ->whereIn('status', [
                ApprovalRequestStatus::Approved,
                ApprovalRequestStatus::Rejected,
                ApprovalRequestStatus::Cancelled,
            ])
            ->latest('id')
            ->paginate(15);
    }

    /**
     * @return Builder<ApprovalRequest>
     */
    public function visibleTo(User $user): Builder
    {
        $query = ApprovalRequest::query();
        $departmentIds = $this->accessScopeService->departmentIdsFor($user);
        $scope = $this->accessScopeService->scopeType($user);

        if ($user->can('approvals.manage-workflows') || $departmentIds === null) {
            return $query;
        }

        $assignedRequestIds = $this->assignedRequestIds($user);

        return $query->where(function (Builder $query) use ($user, $departmentIds, $scope, $assignedRequestIds): void {
            $query->where('requester_id', $user->id);

            if ($assignedRequestIds !== []) {
                $query->orWhereIn('id', $assignedRequestIds);
            }

            if ($departmentIds !== []) {
                $query->orWhereIn('department_id', $departmentIds);
            }

            if ($scope === AccessScopeType::OwnTeam) {
                $query->orWhereHas('department.managers', function (Builder $managers) use ($user): void {
                    $managers->where('user_id', $user->id);
                });
            }
        });
    }

    public function userCanView(User $user, ApprovalRequest $request): bool
    {
        if ($request->requester_id === $user->id) {
            return $user->can('approvals.view') || $user->can('approvals.create');
        }

        if (! $user->can('approvals.view')) {
            return false;
        }

        if ($user->can('approvals.manage-workflows') || $this->accessScopeService->departmentIdsFor($user) === null) {
            return true;
        }

        $request->loadMissing(['steps', 'department']);

        if ($request->steps->contains(fn (ApprovalRequestStep $step): bool => $step->isAssignedTo($user->id))) {
            return true;
        }

        if ($request->department !== null && $this->accessScopeService->canAccessDepartment($user, $request->department)) {
            return true;
        }

        return $this->userIsCurrentApprover($user, $request);
    }

    public function userIsCurrentApprover(User $user, ApprovalRequest $request): bool
    {
        $request->loadMissing('steps');

        $step = $request->steps->first(
            fn (ApprovalRequestStep $step): bool => $step->position === $request->current_position
                && $step->status === ApprovalStepStatus::Pending,
        );

        if (! $step instanceof ApprovalRequestStep) {
            return false;
        }

        $originalAssignment = collect($step->resolved_approvers ?? [])->contains(
            fn (array $approver): bool => (int) $approver['user_id'] === $user->id
                && $approver['source'] !== 'delegation',
        );

        if ($originalAssignment) {
            return true;
        }

        return $this->approverResolver->activeDelegationFor($user, $request, $step->resolved_approvers ?? []) !== null;
    }

    /**
     * @return list<int>
     */
    private function assignedRequestIds(User $user): array
    {
        $delegatorIds = ApprovalDelegation::query()
            ->active()
            ->where('delegate_id', $user->id)
            ->pluck('delegator_id')
            ->all();

        $ids = ApprovalRequestStep::query()
            ->get(['approval_request_id', 'resolved_approvers'])
            ->filter(function (ApprovalRequestStep $step) use ($user, $delegatorIds): bool {
                if ($step->isAssignedTo($user->id)) {
                    return true;
                }

                return collect($step->resolved_approvers ?? [])->contains(
                    fn (array $approver): bool => in_array((int) $approver['user_id'], $delegatorIds, true),
                );
            })
            ->pluck('approval_request_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        return array_values($ids);

    }

    /**
     * @param  Collection<int, ApprovalRequest>  $requests
     * @return LengthAwarePaginator<int, ApprovalRequest>
     */
    private function paginate(Collection $requests): LengthAwarePaginator
    {
        $page = LengthAwarePaginator::resolveCurrentPage();
        $perPage = 15;

        return new LengthAwarePaginator(
            $requests->forPage($page, $perPage)->values(),
            $requests->count(),
            $perPage,
            $page,
            ['path' => LengthAwarePaginator::resolveCurrentPath()],
        );
    }
}
