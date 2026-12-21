<?php

namespace App\Features\Approvals\Controllers;

use App\Features\Approvals\Models\ApprovalDelegation;
use App\Features\Approvals\Requests\StoreApprovalDelegationRequest;
use App\Features\AuditLogs\Services\AuditLogger;
use App\Features\Departments\Models\Department;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Shared\Enums\ApprovalRequestType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ApprovalDelegationController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', ApprovalDelegation::class);

        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $delegations = ApprovalDelegation::query()
            ->with(['delegator:id,name', 'delegate:id,name', 'department:id,name,code'])
            ->where(function ($query) use ($user): void {
                $query->where('delegator_id', $user->id)
                    ->orWhere('delegate_id', $user->id);

                if ($user->can('approvals.manage-workflows')) {
                    $query->orWhereNotNull('id');
                }
            })
            ->latest('id')
            ->get();

        return Inertia::render('approvals/delegations', [
            'delegations' => $delegations->map(fn (ApprovalDelegation $delegation): array => [
                'id' => $delegation->id,
                'request_type' => $delegation->request_type?->value,
                'starts_at' => $delegation->starts_at->toDateTimeString(),
                'ends_at' => $delegation->ends_at->toDateTimeString(),
                'reason' => $delegation->reason,
                'revoked_at' => $delegation->revoked_at?->toDateTimeString(),
                'is_active' => $delegation->isActive(),
                'delegator' => ['id' => $delegation->delegator->id, 'name' => $delegation->delegator->name],
                'delegate' => ['id' => $delegation->delegate->id, 'name' => $delegation->delegate->name],
                'department' => $delegation->department === null ? null : [
                    'id' => $delegation->department->id,
                    'name' => $delegation->department->name,
                ],
                'can_revoke' => $user->can('delete', $delegation) && $delegation->revoked_at === null,
            ])->values(),
            'users' => User::query()->whereKeyNot($user->id)->orderBy('name')->get(['id', 'name', 'email']),
            'departments' => Department::query()->notArchived()->orderBy('name')->get(['id', 'name', 'code']),
            'requestTypes' => collect(ApprovalRequestType::cases())->map(fn (ApprovalRequestType $type): array => [
                'value' => $type->value,
                'label' => $type->label(),
            ])->values(),
            'can' => [
                'create' => $user->can('create', ApprovalDelegation::class),
            ],
        ]);
    }

    public function store(StoreApprovalDelegationRequest $request, AuditLogger $auditLogger): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $delegation = ApprovalDelegation::query()->create([
            'delegator_id' => $user->id,
            'delegate_id' => $request->integer('delegate_id'),
            'request_type' => $request->filled('request_type') ? $request->string('request_type')->toString() : null,
            'department_id' => $request->filled('department_id') ? $request->integer('department_id') : null,
            'starts_at' => $request->string('starts_at')->toString(),
            'ends_at' => $request->string('ends_at')->toString(),
            'reason' => $request->filled('reason') ? $request->string('reason')->toString() : null,
        ]);

        $auditLogger->record(
            action: 'approval.delegation.created',
            auditable: $delegation,
            newValues: $delegation->only(['delegator_id', 'delegate_id', 'starts_at', 'ends_at', 'request_type', 'department_id']),
            actor: $user,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Delegation created.')]);

        return back();
    }

    public function destroy(Request $request, ApprovalDelegation $delegation, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('delete', $delegation);

        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $delegation->forceFill(['revoked_at' => now()])->save();

        $auditLogger->record(
            action: 'approval.delegation.revoked',
            auditable: $delegation,
            actor: $user,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Delegation revoked.')]);

        return back();
    }
}
