<?php

namespace App\Features\Approvals\Services;

use App\Features\Approvals\Models\ApprovalDecision;
use App\Features\Approvals\Models\ApprovalRequest;
use App\Features\Approvals\Models\ApprovalRequestStep;
use App\Features\Approvals\Models\ApprovalStep;
use App\Features\Approvals\Models\ApprovalWorkflow;
use App\Features\Approvals\Models\ApprovalWorkflowVersion;
use App\Features\Approvals\Notifications\ApprovalPendingNotification;
use App\Features\AuditLogs\Services\AuditLogger;
use App\Features\Departments\Models\Department;
use App\Features\Payroll\Services\PayrollApprovalGuard;
use App\Models\User;
use App\Shared\Enums\ApprovalCompletionRule;
use App\Shared\Enums\ApprovalDecisionType;
use App\Shared\Enums\ApprovalRequestStatus;
use App\Shared\Enums\ApprovalRequestType;
use App\Shared\Enums\ApprovalStepStatus;
use App\Shared\Enums\ApprovalVersionStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class ApprovalEngine
{
    public function __construct(
        private ApprovalConditionEvaluator $conditions,
        private ApproverResolver $approverResolver,
        private AuditLogger $auditLogger,
        private PayrollApprovalGuard $payrollGuard,
    ) {}

    /**
     * @param  array{
     *     request_type: string,
     *     title: string,
     *     summary?: string|null,
     *     amount?: float|int|string|null,
     *     department_id?: int|null,
     *     payload?: array<string, mixed>,
     *     resubmitted_from_id?: int|null
     * }  $data
     */
    public function submit(User $requester, array $data): ApprovalRequest
    {
        $requestType = ApprovalRequestType::from($data['request_type']);
        $department = isset($data['department_id'])
            ? Department::query()->find($data['department_id'])
            : null;

        $workflow = $this->resolveWorkflow($requestType, $department);
        $version = $workflow->publishedVersion;

        if ($version === null) {
            throw ValidationException::withMessages([
                'request_type' => 'No published approval workflow is available for this request.',
            ]);
        }

        $version->load(['steps.approvers', 'workflow']);

        return DB::transaction(function () use ($requester, $data, $requestType, $department, $workflow, $version): ApprovalRequest {
            $request = ApprovalRequest::query()->create([
                'approval_workflow_id' => $workflow->id,
                'approval_workflow_version_id' => $version->id,
                'requester_id' => $requester->id,
                'department_id' => $department?->id,
                'resubmitted_from_id' => $data['resubmitted_from_id'] ?? null,
                'request_type' => $requestType,
                'title' => $data['title'],
                'summary' => $data['summary'] ?? null,
                'amount' => $data['amount'] ?? null,
                'payload' => $data['payload'] ?? [],
                'workflow_snapshot' => $this->snapshot($workflow, $version),
                'status' => ApprovalRequestStatus::Pending,
                'submitted_at' => now(),
            ]);

            $request->setRelation('workflow', $workflow);

            foreach ($version->steps as $step) {
                $matches = $this->conditions->matches($step->conditions, $request);

                ApprovalRequestStep::query()->create([
                    'approval_request_id' => $request->id,
                    'approval_step_id' => $step->id,
                    'name' => $step->name,
                    'position' => $step->position,
                    'completion_rule' => $step->completion_rule,
                    'conditions' => $step->conditions,
                    'deadline_hours' => $step->deadline_hours,
                    'escalate_to_role' => $step->escalate_to_role,
                    'required_permission' => $step->required_permission,
                    'prevent_self_approval' => $step->prevent_self_approval,
                    'resolved_approvers' => [],
                    'status' => $matches ? ApprovalStepStatus::Waiting : ApprovalStepStatus::Skipped,
                ]);
            }

            $this->activateNextStep($request->fresh(['steps', 'workflow', 'requester']) ?? $request);

            $this->auditLogger->record(
                action: 'approval.submitted',
                auditable: $request,
                newValues: $request->only(['title', 'request_type', 'status', 'department_id', 'approval_workflow_version_id']),
                actor: $requester,
            );

            return $request->fresh(['steps', 'workflow', 'requester', 'department']) ?? $request;
        });
    }

    public function approve(User $actor, ApprovalRequest $request, ?string $comment = null, ?string $idempotencyKey = null): ApprovalRequest
    {
        return $this->decide($actor, $request, ApprovalDecisionType::Approved, $comment, $idempotencyKey);
    }

    public function reject(User $actor, ApprovalRequest $request, ?string $comment = null, ?string $idempotencyKey = null): ApprovalRequest
    {
        return $this->decide($actor, $request, ApprovalDecisionType::Rejected, $comment, $idempotencyKey);
    }

    public function resubmit(User $actor, ApprovalRequest $request): ApprovalRequest
    {
        if ($request->requester_id !== $actor->id) {
            throw ValidationException::withMessages([
                'request' => 'Only the original requester can resubmit this request.',
            ]);
        }

        if ($request->status !== ApprovalRequestStatus::Rejected) {
            throw ValidationException::withMessages([
                'request' => 'Only rejected requests can be resubmitted.',
            ]);
        }

        return $this->submit($actor, [
            'request_type' => $request->request_type->value,
            'title' => $request->title,
            'summary' => $request->summary,
            'amount' => $request->amount,
            'department_id' => $request->department_id,
            'payload' => $request->payload ?? [],
            'resubmitted_from_id' => $request->id,
        ]);
    }

    public function escalateOverdue(): int
    {
        $count = 0;

        ApprovalRequestStep::query()
            ->with(['request.workflow', 'request.department'])
            ->where('status', ApprovalStepStatus::Pending)
            ->whereNotNull('due_at')
            ->where('due_at', '<=', now())
            ->whereNull('escalated_at')
            ->orderBy('id')
            ->each(function (ApprovalRequestStep $step) use (&$count): void {
                DB::transaction(function () use ($step, &$count): void {
                    $locked = ApprovalRequestStep::query()->whereKey($step->id)->lockForUpdate()->first();

                    if ($locked === null || $locked->status !== ApprovalStepStatus::Pending || $locked->escalated_at !== null) {
                        return;
                    }

                    $request = $locked->request()->lockForUpdate()->first();

                    if ($request === null || ! $request->isPending()) {
                        return;
                    }

                    $resolved = $locked->resolved_approvers ?? [];

                    if ($locked->escalate_to_role !== null) {
                        $roleUsers = User::query()->role($locked->escalate_to_role)->orderBy('id')->get();

                        foreach ($roleUsers as $user) {
                            $resolved[] = [
                                'user_id' => $user->id,
                                'source' => 'escalation',
                                'delegated_from_id' => null,
                            ];
                        }
                    }

                    $unique = [];

                    foreach ($resolved as $approver) {
                        $unique[(int) $approver['user_id']] = $approver;
                    }

                    $locked->forceFill([
                        'resolved_approvers' => array_values($unique),
                        'escalated_at' => now(),
                    ])->save();

                    $this->notifyApprovers($request, $locked->fresh() ?? $locked);

                    $this->auditLogger->record(
                        action: 'approval.escalated',
                        auditable: $request,
                        newValues: [
                            'step_id' => $locked->id,
                            'escalate_to_role' => $locked->escalate_to_role,
                        ],
                    );

                    $count++;
                });
            });

        return $count;
    }

    private function decide(
        User $actor,
        ApprovalRequest $request,
        ApprovalDecisionType $decision,
        ?string $comment,
        ?string $idempotencyKey,
    ): ApprovalRequest {
        return DB::transaction(function () use ($actor, $request, $decision, $comment, $idempotencyKey): ApprovalRequest {
            $locked = ApprovalRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();
            $locked->load(['workflow', 'steps.decisions', 'department', 'requester']);

            if ($idempotencyKey !== null) {
                $existing = ApprovalDecision::query()->where('idempotency_key', $idempotencyKey)->first();

                if ($existing !== null) {
                    return $locked->fresh(['steps', 'decisions', 'workflow']) ?? $locked;
                }
            }

            if (! $locked->isPending()) {
                throw ValidationException::withMessages([
                    'request' => 'This request is no longer awaiting a decision.',
                ]);
            }

            $step = $locked->steps->firstWhere('position', $locked->current_position);

            if (! $step instanceof ApprovalRequestStep || $step->status !== ApprovalStepStatus::Pending) {
                throw ValidationException::withMessages([
                    'request' => 'There is no active approval step for this request.',
                ]);
            }

            $requiredPermission = $decision === ApprovalDecisionType::Approved ? 'approvals.approve' : 'approvals.reject';

            if (! $actor->can($requiredPermission)) {
                throw ValidationException::withMessages([
                    'request' => 'You do not have permission to record this decision.',
                ]);
            }

            $this->assertCanDecide($actor, $locked, $step);

            if ($step->decisions->contains(fn (ApprovalDecision $existing): bool => $existing->actor_id === $actor->id)) {
                throw ValidationException::withMessages([
                    'request' => 'You have already recorded a decision for this step.',
                ]);
            }

            $originalAssignment = collect($step->resolved_approvers ?? [])->first(
                fn (array $approver): bool => (int) $approver['user_id'] === $actor->id
                    && $approver['source'] !== 'delegation',
            );
            $delegation = $this->approverResolver->activeDelegationFor($actor, $locked, $step->resolved_approvers ?? []);

            if ($originalAssignment === null && $delegation === null) {
                throw ValidationException::withMessages([
                    'request' => 'You are not assigned to the active approval step.',
                ]);
            }

            $onBehalfOf = null;

            if ($originalAssignment === null) {
                $onBehalfOf = $delegation->delegator_id;
            }

            ApprovalDecision::query()->create([
                'approval_request_id' => $locked->id,
                'approval_request_step_id' => $step->id,
                'actor_id' => $actor->id,
                'on_behalf_of_id' => $onBehalfOf,
                'decision' => $decision,
                'comment' => $comment,
                'idempotency_key' => $idempotencyKey,
            ]);

            if ($decision === ApprovalDecisionType::Rejected) {
                $step->forceFill([
                    'status' => ApprovalStepStatus::Rejected,
                    'completed_at' => now(),
                ])->save();

                $locked->forceFill([
                    'status' => ApprovalRequestStatus::Rejected,
                    'completed_at' => now(),
                    'current_position' => $step->position,
                ])->save();
            } else {
                $this->completeStepIfReady($locked, $step->fresh(['decisions']) ?? $step);
            }

            $this->auditLogger->record(
                action: $decision === ApprovalDecisionType::Approved ? 'approval.approved' : 'approval.rejected',
                auditable: $locked,
                newValues: [
                    'step_id' => $step->id,
                    'decision' => $decision->value,
                    'comment' => $comment,
                    'on_behalf_of_id' => $onBehalfOf,
                ],
                actor: $actor,
            );

            return $locked->fresh(['steps.decisions', 'decisions.actor', 'workflow', 'requester', 'department']) ?? $locked;
        });
    }

    private function completeStepIfReady(ApprovalRequest $request, ApprovalRequestStep $step): void
    {
        $approvedActorIds = $step->decisions
            ->filter(fn (ApprovalDecision $decision): bool => $decision->decision === ApprovalDecisionType::Approved)
            ->pluck('actor_id')
            ->all();

        $requiredIds = $step->resolvedApproverIds();
        $isComplete = $step->completion_rule === ApprovalCompletionRule::Any
            ? $approvedActorIds !== []
            : collect($requiredIds)->every(fn (int $userId): bool => in_array($userId, $approvedActorIds, true)
                || $step->decisions->contains(fn (ApprovalDecision $decision): bool => $decision->on_behalf_of_id === $userId
                    && $decision->decision === ApprovalDecisionType::Approved));

        if (! $isComplete) {
            return;
        }

        $step->forceFill([
            'status' => ApprovalStepStatus::Approved,
            'completed_at' => now(),
        ])->save();

        $this->activateNextStep($request->fresh(['steps', 'workflow', 'requester']) ?? $request);
    }

    private function activateNextStep(ApprovalRequest $request): void
    {
        $request->loadMissing(['steps', 'workflow', 'department']);

        $next = $request->steps
            ->first(fn (ApprovalRequestStep $step): bool => $step->status === ApprovalStepStatus::Waiting);

        if (! $next instanceof ApprovalRequestStep) {
            $request->forceFill([
                'status' => ApprovalRequestStatus::Approved,
                'current_position' => null,
                'completed_at' => now(),
            ])->save();

            return;
        }

        $definition = $next->approval_step_id === null
            ? null
            : ApprovalStep::query()->with('approvers')->find($next->approval_step_id);

        if ($definition === null) {
            throw ValidationException::withMessages([
                'request' => 'The approval workflow snapshot is missing a required step.',
            ]);
        }

        $resolved = $this->approverResolver->resolve($definition, $request);

        if ($resolved === []) {
            throw ValidationException::withMessages([
                'request' => 'No eligible approvers could be resolved for step '.$next->name.'.',
            ]);
        }

        $next->forceFill([
            'resolved_approvers' => $resolved,
            'status' => ApprovalStepStatus::Pending,
            'started_at' => now(),
            'due_at' => $next->deadline_hours === null ? null : now()->addHours($next->deadline_hours),
        ])->save();

        $request->forceFill([
            'current_position' => $next->position,
            'status' => ApprovalRequestStatus::Pending,
        ])->save();

        $this->notifyApprovers($request, $next);
    }

    private function assertCanDecide(User $actor, ApprovalRequest $request, ApprovalRequestStep $step): void
    {
        $this->payrollGuard->ensureCanDecide($actor, $request, $step);

        if ($step->required_permission !== null && ! $actor->can($step->required_permission)) {
            throw ValidationException::withMessages([
                'request' => 'You do not have the permission required for this approval step.',
            ]);
        }

        if (($step->prevent_self_approval || ($request->workflow_snapshot['prevent_self_approval'] ?? true)) && $actor->id === $request->requester_id) {
            throw ValidationException::withMessages([
                'request' => 'You cannot approve or reject your own request.',
            ]);
        }

        if ($request->workflow_snapshot['require_separation_of_duties'] ?? false) {
            $this->assertSeparationOfDuties($actor, $request, $step);
        }
    }

    private function assertSeparationOfDuties(User $actor, ApprovalRequest $request, ApprovalRequestStep $step): void
    {
        if ($actor->id === $request->requester_id) {
            throw ValidationException::withMessages([
                'request' => 'Separation of duties prevents the preparer from deciding this request.',
            ]);
        }

        $alreadyDecided = $request->decisions()
            ->where('actor_id', $actor->id)
            ->exists();

        $isReleaseStep = $step->required_permission === 'payroll.release'
            || str_contains(mb_strtolower($step->name), 'release');

        if ($alreadyDecided && $isReleaseStep) {
            throw ValidationException::withMessages([
                'request' => 'The same person cannot approve and release this request.',
            ]);
        }
    }

    private function resolveWorkflow(ApprovalRequestType $requestType, ?Department $department): ApprovalWorkflow
    {
        $query = ApprovalWorkflow::query()
            ->with('publishedVersion')
            ->where('request_type', $requestType)
            ->where('is_active', true);

        if ($department !== null) {
            $departmentWorkflow = (clone $query)
                ->where('department_id', $department->id)
                ->first();

            if ($departmentWorkflow !== null) {
                return $departmentWorkflow;
            }
        }

        $workflow = $query->whereNull('department_id')->first();

        if ($workflow === null) {
            throw ValidationException::withMessages([
                'request_type' => 'No active approval workflow is configured for this request type.',
            ]);
        }

        return $workflow;
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(ApprovalWorkflow $workflow, ApprovalWorkflowVersion $version): array
    {
        return [
            'workflow_id' => $workflow->id,
            'workflow_code' => $workflow->code,
            'version' => $version->version,
            'prevent_self_approval' => $version->settings['prevent_self_approval'] ?? $workflow->prevent_self_approval,
            'require_separation_of_duties' => $version->settings['require_separation_of_duties'] ?? $workflow->require_separation_of_duties,
            'steps' => $version->steps->map(fn (ApprovalStep $step): array => [
                'id' => $step->id,
                'name' => $step->name,
                'position' => $step->position,
                'completion_rule' => $step->completion_rule->value,
                'conditions' => $step->conditions,
                'required_permission' => $step->required_permission,
                'approvers' => $step->approvers->map(fn ($approver): array => [
                    'type' => $approver->approver_type->value,
                    'user_id' => $approver->user_id,
                    'role_name' => $approver->role_name,
                ])->values()->all(),
            ])->values()->all(),
        ];
    }

    private function notifyApprovers(ApprovalRequest $request, ApprovalRequestStep $step): void
    {
        $users = User::query()->whereIn('id', $step->resolvedApproverIds() ?: [0])->get();

        if ($users->isEmpty()) {
            return;
        }

        Notification::send($users, new ApprovalPendingNotification($request));
    }

    public function publish(User $actor, ApprovalWorkflowVersion $version): ApprovalWorkflowVersion
    {
        return DB::transaction(function () use ($actor, $version): ApprovalWorkflowVersion {
            ApprovalWorkflow::query()->whereKey($version->approval_workflow_id)->lockForUpdate()->firstOrFail();
            $version = ApprovalWorkflowVersion::query()->lockForUpdate()->findOrFail($version->id);
            $version->load(['steps.approvers', 'workflow.versions']);

            if (! $version->isDraft()) {
                throw ValidationException::withMessages([
                    'version' => 'Only draft workflow versions can be published.',
                ]);
            }

            if ($version->steps->isEmpty()) {
                throw ValidationException::withMessages([
                    'steps' => 'A workflow version must include at least one step before publishing.',
                ]);
            }

            foreach ($version->steps as $step) {
                if ($step->approvers->isEmpty()) {
                    throw ValidationException::withMessages([
                        'steps' => 'Each workflow step must have at least one approver.',
                    ]);
                }
            }

            ApprovalWorkflowVersion::query()
                ->where('approval_workflow_id', $version->approval_workflow_id)
                ->where('status', ApprovalVersionStatus::Published)
                ->update(['status' => ApprovalVersionStatus::Disabled]);

            $version->forceFill([
                'status' => ApprovalVersionStatus::Published,
                'published_at' => now(),
                'published_by' => $actor->id,
            ])->save();

            $version->workflow->forceFill(['is_active' => true, ...($version->settings ?? [])])->save();

            $this->auditLogger->record(
                action: 'approval.workflow.published',
                auditable: $version->workflow,
                newValues: [
                    'version' => $version->version,
                    'status' => ApprovalVersionStatus::Published->value,
                ],
                actor: $actor,
            );

            return $version->refresh();
        });
    }
}
