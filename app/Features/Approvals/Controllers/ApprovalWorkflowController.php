<?php

namespace App\Features\Approvals\Controllers;

use App\Features\AccessControl\Models\Role;
use App\Features\Approvals\Actions\SaveApprovalWorkflowAction;
use App\Features\Approvals\Models\ApprovalStep;
use App\Features\Approvals\Models\ApprovalStepApprover;
use App\Features\Approvals\Models\ApprovalWorkflow;
use App\Features\Approvals\Models\ApprovalWorkflowVersion;
use App\Features\Approvals\Requests\StoreApprovalWorkflowRequest;
use App\Features\Approvals\Requests\UpdateApprovalWorkflowRequest;
use App\Features\Approvals\Services\ApprovalEngine;
use App\Features\Departments\Models\Department;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Shared\Enums\ApprovalApproverType;
use App\Shared\Enums\ApprovalCompletionRule;
use App\Shared\Enums\ApprovalConditionOperator;
use App\Shared\Enums\ApprovalRequestType;
use App\Shared\Support\PermissionCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ApprovalWorkflowController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', ApprovalWorkflow::class);

        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return Inertia::render('approvals/workflows/index', [
            'workflows' => ApprovalWorkflow::query()
                ->with(['department:id,name,code', 'publishedVersion', 'draftVersion'])
                ->orderBy('name')
                ->get()
                ->map(fn (ApprovalWorkflow $workflow): array => [
                    'id' => $workflow->id,
                    'name' => $workflow->name,
                    'code' => $workflow->code,
                    'request_type' => $workflow->request_type->value,
                    'request_type_label' => $workflow->request_type->label(),
                    'is_active' => $workflow->is_active,
                    'department' => $workflow->department === null ? null : [
                        'id' => $workflow->department->id,
                        'name' => $workflow->department->name,
                    ],
                    'published_version' => $workflow->publishedVersion?->version,
                    'draft_version' => $workflow->draftVersion?->version,
                ])
                ->values(),
            'can' => [
                'create' => $user->can('create', ApprovalWorkflow::class),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', ApprovalWorkflow::class);

        return Inertia::render('approvals/workflows/create', $this->formOptions());
    }

    public function store(StoreApprovalWorkflowRequest $request, SaveApprovalWorkflowAction $saveWorkflow): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $workflow = $saveWorkflow->create($user, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Workflow draft created.')]);

        return to_route('approvals.workflows.show', $workflow);
    }

    public function show(Request $request, ApprovalWorkflow $workflow): Response
    {
        $this->authorize('view', $workflow);

        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $workflow->load(['department:id,name,code', 'versions.steps.approvers', 'publishedVersion', 'draftVersion']);

        return Inertia::render('approvals/workflows/show', [
            'workflow' => [
                'id' => $workflow->id,
                'name' => $workflow->name,
                'code' => $workflow->code,
                'description' => $workflow->description,
                'request_type' => $workflow->request_type->value,
                'request_type_label' => $workflow->request_type->label(),
                'prevent_self_approval' => $workflow->draftVersion?->settings['prevent_self_approval'] ?? $workflow->publishedVersion?->settings['prevent_self_approval'] ?? $workflow->prevent_self_approval,
                'require_separation_of_duties' => $workflow->draftVersion?->settings['require_separation_of_duties'] ?? $workflow->publishedVersion?->settings['require_separation_of_duties'] ?? $workflow->require_separation_of_duties,
                'is_active' => $workflow->is_active,
                'department' => $workflow->department === null ? null : [
                    'id' => $workflow->department->id,
                    'name' => $workflow->department->name,
                    'code' => $workflow->department->code,
                ],
                'versions' => $workflow->versions->map(fn (ApprovalWorkflowVersion $version): array => [
                    'id' => $version->id,
                    'version' => $version->version,
                    'status' => $version->status->value,
                    'published_at' => $version->published_at?->toDateTimeString(),
                    'steps' => $version->steps->map(fn (ApprovalStep $step): array => [
                        'id' => $step->id,
                        'name' => $step->name,
                        'position' => $step->position,
                        'completion_rule' => $step->completion_rule->value,
                        'conditions' => $step->conditions,
                        'deadline_hours' => $step->deadline_hours,
                        'escalate_to_role' => $step->escalate_to_role,
                        'required_permission' => $step->required_permission,
                        'prevent_self_approval' => $step->prevent_self_approval,
                        'approvers' => $step->approvers->map(fn (ApprovalStepApprover $approver): array => [
                            'id' => $approver->id,
                            'approver_type' => $approver->approver_type->value,
                            'user_id' => $approver->user_id,
                            'role_name' => $approver->role_name,
                        ])->values(),
                    ])->values(),
                ])->values(),
            ],
            'can' => [
                'update' => $user->can('update', $workflow),
                'publish' => $user->can('publish', $workflow),
                'disable' => $user->can('disable', $workflow),
            ],
            ...$this->formOptions(),
        ]);
    }

    public function update(UpdateApprovalWorkflowRequest $request, ApprovalWorkflow $workflow, SaveApprovalWorkflowAction $saveWorkflow): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $saveWorkflow->updateDraft($user, $workflow, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Workflow draft saved.')]);

        return to_route('approvals.workflows.show', $workflow);
    }

    public function publish(Request $request, ApprovalWorkflow $workflow, ApprovalEngine $engine): RedirectResponse
    {
        $this->authorize('publish', $workflow);

        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $draft = $workflow->draftVersion;
        if ($draft === null) {
            throw ValidationException::withMessages(['version' => 'Save a draft before publishing.']);
        }
        $engine->publish($user, $draft);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Workflow version published.')]);

        return to_route('approvals.workflows.show', $workflow);
    }

    public function disable(Request $request, ApprovalWorkflow $workflow, SaveApprovalWorkflowAction $saveWorkflow): RedirectResponse
    {
        $this->authorize('disable', $workflow);

        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $saveWorkflow->disable($user, $workflow);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Workflow disabled.')]);

        return to_route('approvals.workflows.show', $workflow);
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'requestTypes' => collect(ApprovalRequestType::cases())->map(fn (ApprovalRequestType $type): array => [
                'value' => $type->value,
                'label' => $type->label(),
            ])->values(),
            'completionRules' => collect(ApprovalCompletionRule::cases())->map(fn (ApprovalCompletionRule $rule): array => [
                'value' => $rule->value,
                'label' => $rule->label(),
            ])->values(),
            'approverTypes' => collect(ApprovalApproverType::cases())->map(fn (ApprovalApproverType $type): array => [
                'value' => $type->value,
                'label' => $type->label(),
            ])->values(),
            'operators' => collect(ApprovalConditionOperator::cases())->map(fn (ApprovalConditionOperator $operator): array => [
                'value' => $operator->value,
                'label' => $operator->label(),
            ])->values(),
            'roles' => Role::query()->orderBy('name')->get()->map(fn ($role): array => ['value' => $role->name, 'label' => $role->name])->values(),
            'permissions' => PermissionCatalog::all(),
            'departments' => Department::query()->notArchived()->orderBy('path')->get(['id', 'name', 'code']),
            'users' => User::query()->orderBy('name')->get(['id', 'name', 'email']),
        ];
    }
}
