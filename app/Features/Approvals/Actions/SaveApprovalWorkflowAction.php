<?php

namespace App\Features\Approvals\Actions;

use App\Features\Approvals\Models\ApprovalStep;
use App\Features\Approvals\Models\ApprovalStepApprover;
use App\Features\Approvals\Models\ApprovalWorkflow;
use App\Features\Approvals\Models\ApprovalWorkflowVersion;
use App\Features\AuditLogs\Services\AuditLogger;
use App\Models\User;
use App\Shared\Enums\ApprovalVersionStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveApprovalWorkflowAction
{
    public function __construct(private AuditLogger $auditLogger) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, array $data): ApprovalWorkflow
    {
        return DB::transaction(function () use ($actor, $data): ApprovalWorkflow {
            $workflow = ApprovalWorkflow::query()->create([
                'name' => $data['name'],
                'code' => $data['code'],
                'request_type' => $data['request_type'],
                'department_id' => $data['department_id'] ?? null,
                'description' => $data['description'] ?? null,
                'prevent_self_approval' => $data['prevent_self_approval'] ?? true,
                'require_separation_of_duties' => $data['require_separation_of_duties'] ?? false,
                'is_active' => true,
            ]);

            $version = ApprovalWorkflowVersion::query()->create([
                'approval_workflow_id' => $workflow->id,
                'version' => 1,
                'status' => ApprovalVersionStatus::Draft,
                'settings' => $workflow->only(['prevent_self_approval', 'require_separation_of_duties']),
            ]);

            $this->replaceSteps($version, $data['steps'] ?? []);

            $this->auditLogger->record(
                action: 'approval.workflow.created',
                auditable: $workflow,
                newValues: $workflow->only(['name', 'code', 'request_type', 'department_id']),
                actor: $actor,
            );

            return $workflow->fresh(['versions.steps.approvers', 'department']) ?? $workflow;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateDraft(User $actor, ApprovalWorkflow $workflow, array $data): ApprovalWorkflow
    {
        return DB::transaction(function () use ($actor, $workflow, $data): ApprovalWorkflow {
            $workflow = ApprovalWorkflow::query()->lockForUpdate()->findOrFail($workflow->id);
            $workflow->forceFill([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
            ])->save();

            $draft = $workflow->draftVersion;

            if ($draft === null) {
                $draft = $this->createDraftFromLatest($workflow);
            }

            $draft->fill(['settings' => [
                'prevent_self_approval' => $data['prevent_self_approval'] ?? true,
                'require_separation_of_duties' => $data['require_separation_of_duties'] ?? false,
            ]])->save();
            $this->replaceSteps($draft, $data['steps'] ?? []);

            $this->auditLogger->record(
                action: 'approval.workflow.updated',
                auditable: $workflow,
                newValues: [
                    'name' => $workflow->name,
                    'draft_version' => $draft->version,
                ],
                actor: $actor,
            );

            return $workflow->fresh(['versions.steps.approvers', 'department', 'draftVersion', 'publishedVersion']) ?? $workflow;
        });
    }

    public function createDraftFromLatest(ApprovalWorkflow $workflow): ApprovalWorkflowVersion
    {
        $workflow->load(['versions.steps.approvers', 'draftVersion']);

        if ($workflow->draftVersion !== null) {
            return $workflow->draftVersion;
        }

        $latest = $workflow->versions()->with('steps.approvers')->orderByDesc('version')->first();
        $nextVersion = $latest === null ? 1 : $latest->version + 1;

        $draft = ApprovalWorkflowVersion::query()->create([
            'approval_workflow_id' => $workflow->id,
            'version' => $nextVersion,
            'status' => ApprovalVersionStatus::Draft,
            'settings' => $latest->settings ?? $workflow->only(['prevent_self_approval', 'require_separation_of_duties']),
        ]);

        if ($latest !== null) {
            foreach ($latest->steps as $step) {
                $copy = ApprovalStep::query()->create([
                    'approval_workflow_version_id' => $draft->id,
                    'name' => $step->name,
                    'position' => $step->position,
                    'completion_rule' => $step->completion_rule,
                    'conditions' => $step->conditions,
                    'deadline_hours' => $step->deadline_hours,
                    'escalate_to_role' => $step->escalate_to_role,
                    'required_permission' => $step->required_permission,
                    'prevent_self_approval' => $step->prevent_self_approval,
                ]);

                foreach ($step->approvers as $approver) {
                    ApprovalStepApprover::query()->create([
                        'approval_step_id' => $copy->id,
                        'approver_type' => $approver->approver_type,
                        'user_id' => $approver->user_id,
                        'role_name' => $approver->role_name,
                    ]);
                }
            }
        }

        return $draft;
    }

    public function disable(User $actor, ApprovalWorkflow $workflow): ApprovalWorkflow
    {
        return DB::transaction(function () use ($actor, $workflow): ApprovalWorkflow {
            $workflow = ApprovalWorkflow::query()->lockForUpdate()->findOrFail($workflow->id);
            $workflow->forceFill(['is_active' => false])->save();

            $workflow->versions()
                ->where('status', ApprovalVersionStatus::Published)
                ->update(['status' => ApprovalVersionStatus::Disabled]);

            $this->auditLogger->record(
                action: 'approval.workflow.disabled',
                auditable: $workflow,
                newValues: ['is_active' => false],
                actor: $actor,
            );

            return $workflow->refresh();
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $steps
     */
    private function replaceSteps(ApprovalWorkflowVersion $version, array $steps): void
    {
        if (! $version->isDraft()) {
            throw ValidationException::withMessages([
                'steps' => 'Published workflow versions cannot be edited. Create a new draft instead.',
            ]);
        }

        $version->steps()->each(function (ApprovalStep $step): void {
            $step->approvers()->delete();
            $step->delete();
        });

        foreach (array_values($steps) as $index => $stepData) {
            $step = ApprovalStep::query()->create([
                'approval_workflow_version_id' => $version->id,
                'name' => $stepData['name'],
                'position' => $index + 1,
                'completion_rule' => $stepData['completion_rule'],
                'conditions' => $stepData['conditions'] ?? null,
                'deadline_hours' => $stepData['deadline_hours'] ?? null,
                'escalate_to_role' => $stepData['escalate_to_role'] ?? null,
                'required_permission' => $stepData['required_permission'] ?? 'approvals.approve',
                'prevent_self_approval' => $stepData['prevent_self_approval'] ?? true,
            ]);

            foreach ($stepData['approvers'] ?? [] as $approver) {
                ApprovalStepApprover::query()->create([
                    'approval_step_id' => $step->id,
                    'approver_type' => $approver['approver_type'],
                    'user_id' => $approver['user_id'] ?? null,
                    'role_name' => $approver['role_name'] ?? null,
                ]);
            }
        }
    }
}
