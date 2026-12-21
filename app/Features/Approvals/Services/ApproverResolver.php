<?php

namespace App\Features\Approvals\Services;

use App\Features\AccessControl\Services\AccessScopeService;
use App\Features\Approvals\Models\ApprovalDelegation;
use App\Features\Approvals\Models\ApprovalRequest;
use App\Features\Approvals\Models\ApprovalStep;
use App\Features\Approvals\Models\ApprovalStepApprover;
use App\Features\Departments\Models\Department;
use App\Features\Departments\Models\DepartmentManager;
use App\Models\User;
use App\Shared\Enums\ApprovalApproverType;
use App\Shared\Enums\DepartmentManagerRole;
use App\Shared\Enums\SystemRole;
use Illuminate\Support\Collection;

class ApproverResolver
{
    public function __construct(private AccessScopeService $accessScopeService) {}

    /**
     * @return list<array{user_id: int, source: string, delegated_from_id: int|null}>
     */
    public function resolve(ApprovalStep $step, ApprovalRequest $request): array
    {
        $step->loadMissing('approvers');

        $resolved = [];

        foreach ($step->approvers as $approver) {
            foreach ($this->usersFor($approver, $request) as $user) {
                $resolved[$user->id] = [
                    'user_id' => $user->id,
                    'source' => $approver->approver_type->value,
                    'delegated_from_id' => null,
                ];
            }
        }

        foreach ($this->delegatesFor(array_keys($resolved), $request) as $delegation) {
            $resolved[$delegation->delegate_id] = [
                'user_id' => $delegation->delegate_id,
                'source' => 'delegation',
                'delegated_from_id' => $delegation->delegator_id,
            ];
        }

        if ($step->prevent_self_approval || ($request->workflow_snapshot['prevent_self_approval'] ?? true)) {
            unset($resolved[$request->requester_id]);
        }

        return array_values($resolved);
    }

    /**
     * @return Collection<int, User>
     */
    private function usersFor(ApprovalStepApprover $approver, ApprovalRequest $request): Collection
    {
        return match ($approver->approver_type) {
            ApprovalApproverType::User => $this->specificUser($approver),
            ApprovalApproverType::Role => $this->usersWithRole($approver->role_name, $request->department),
            ApprovalApproverType::DepartmentManager => $this->departmentLeaders($request->department, DepartmentManagerRole::Manager),
            ApprovalApproverType::DepartmentSupervisor => $this->departmentLeaders($request->department, DepartmentManagerRole::Supervisor),
        };
    }

    /**
     * @return Collection<int, User>
     */
    private function specificUser(ApprovalStepApprover $approver): Collection
    {
        if ($approver->user_id === null) {
            return collect();
        }

        $user = User::query()->find($approver->user_id);

        return $user === null ? collect() : collect([$user]);
    }

    /**
     * @return Collection<int, User>
     */
    private function usersWithRole(?string $roleName, ?Department $department): Collection
    {
        if ($roleName === null || $roleName === '') {
            return collect();
        }

        return User::query()
            ->role($roleName)
            ->orderBy('id')
            ->get()
            ->filter(fn (User $user): bool => $this->userCanCoverDepartment($user, $department))
            ->values();
    }

    /**
     * @return Collection<int, User>
     */
    private function departmentLeaders(?Department $department, DepartmentManagerRole $role): Collection
    {
        if ($department === null) {
            return collect();
        }

        $userIds = DepartmentManager::query()
            ->active()
            ->where('department_id', $department->id)
            ->where('role', $role)
            ->pluck('user_id');

        if ($userIds->isNotEmpty()) {
            return User::query()->whereIn('id', $userIds)->orderBy('id')->get();
        }

        $fallbackRole = $role === DepartmentManagerRole::Manager
            ? SystemRole::DepartmentManager->value
            : SystemRole::TeamLeader->value;

        return $this->usersWithRole($fallbackRole, $department);
    }

    private function userCanCoverDepartment(User $user, ?Department $department): bool
    {
        if ($department === null) {
            return true;
        }

        if ($this->accessScopeService->canAccessDepartment($user, $department)) {
            return true;
        }

        return DepartmentManager::query()
            ->active()
            ->where('department_id', $department->id)
            ->where('user_id', $user->id)
            ->exists();
    }

    /**
     * @param  list<int|string>  $delegatorIds
     * @return Collection<int, ApprovalDelegation>
     */
    private function delegatesFor(array $delegatorIds, ApprovalRequest $request): Collection
    {
        if ($delegatorIds === []) {
            return collect();
        }

        return ApprovalDelegation::query()
            ->active()
            ->whereIn('delegator_id', $delegatorIds)
            ->where(function ($query) use ($request): void {
                $query->whereNull('request_type')
                    ->orWhere('request_type', $request->request_type);
            })
            ->where(function ($query) use ($request): void {
                $query->whereNull('department_id');

                if ($request->department_id !== null) {
                    $query->orWhere('department_id', $request->department_id);
                }
            })
            ->get();
    }

    /**
     * @param  list<array{user_id: int, source: string, delegated_from_id: int|null}>  $resolvedApprovers
     */
    public function activeDelegationFor(User $actor, ApprovalRequest $request, array $resolvedApprovers): ?ApprovalDelegation
    {
        $delegatorIds = collect($resolvedApprovers)
            ->pluck('user_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();

        $direct = collect($resolvedApprovers)->first(
            fn (array $approver): bool => (int) $approver['user_id'] === $actor->id
                && ($approver['delegated_from_id'] ?? null) !== null,
        );

        if (is_array($direct) && isset($direct['delegated_from_id'])) {
            return ApprovalDelegation::query()
                ->active()
                ->where('delegator_id', $direct['delegated_from_id'])
                ->where('delegate_id', $actor->id)
                ->first();
        }

        return ApprovalDelegation::query()
            ->active()
            ->where('delegate_id', $actor->id)
            ->whereIn('delegator_id', $delegatorIds === [] ? [0] : $delegatorIds)
            ->where(function ($query) use ($request): void {
                $query->whereNull('request_type')
                    ->orWhere('request_type', $request->request_type);
            })
            ->where(function ($query) use ($request): void {
                $query->whereNull('department_id');

                if ($request->department_id !== null) {
                    $query->orWhere('department_id', $request->department_id);
                }
            })
            ->first();
    }
}
