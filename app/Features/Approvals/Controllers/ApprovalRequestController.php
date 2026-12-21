<?php

namespace App\Features\Approvals\Controllers;

use App\Features\AccessControl\Services\AccessScopeService;
use App\Features\Approvals\Models\ApprovalAttachment;
use App\Features\Approvals\Models\ApprovalDecision;
use App\Features\Approvals\Models\ApprovalRequest;
use App\Features\Approvals\Models\ApprovalRequestStep;
use App\Features\Approvals\Requests\StoreApprovalRequestRequest;
use App\Features\Approvals\Services\ApprovalEngine;
use App\Features\Departments\Models\Department;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Shared\Enums\ApprovalRequestType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;

class ApprovalRequestController extends Controller
{
    public function create(Request $request, AccessScopeService $accessScopeService): Response
    {
        $this->authorize('create', ApprovalRequest::class);

        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return Inertia::render('approvals/create', [
            'requestTypes' => collect(ApprovalRequestType::cases())->map(fn (ApprovalRequestType $type): array => [
                'value' => $type->value,
                'label' => $type->label(),
            ])->values(),
            'departments' => $this->departmentOptions($user, $accessScopeService),
        ]);
    }

    public function store(StoreApprovalRequestRequest $request, ApprovalEngine $engine): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $approvalRequest = $engine->submit($user, [
            'request_type' => $request->string('request_type')->toString(),
            'title' => $request->string('title')->toString(),
            'summary' => $request->filled('summary') ? $request->string('summary')->toString() : null,
            'amount' => $request->filled('amount') ? $request->input('amount') : null,
            'department_id' => $request->filled('department_id') ? $request->integer('department_id') : null,
            'payload' => $request->input('payload', []),
        ]);

        $this->storeUploadedAttachments($request, $approvalRequest, $user);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Approval request submitted.')]);

        return to_route('approvals.show', $approvalRequest);
    }

    public function show(Request $request, ApprovalRequest $approvalRequest): Response
    {
        $approvalRequest->load([
            'workflow',
            'workflowVersion',
            'requester:id,name,email',
            'department:id,name,code',
            'steps.decisions.actor:id,name',
            'decisions.actor:id,name',
            'decisions.onBehalfOf:id,name',
            'attachments',
        ]);

        $this->authorize('view', $approvalRequest);

        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return Inertia::render('approvals/show', [
            'approvalRequest' => [
                'id' => $approvalRequest->id,
                'title' => $approvalRequest->title,
                'summary' => $approvalRequest->summary,
                'amount' => $approvalRequest->amount,
                'status' => $approvalRequest->status->value,
                'request_type' => $approvalRequest->request_type->value,
                'request_type_label' => $approvalRequest->request_type->label(),
                'submitted_at' => $approvalRequest->submitted_at?->toDateTimeString(),
                'completed_at' => $approvalRequest->completed_at?->toDateTimeString(),
                'current_position' => $approvalRequest->current_position,
                'workflow_snapshot' => $approvalRequest->workflow_snapshot,
                'workflow' => [
                    'id' => $approvalRequest->workflow->id,
                    'name' => $approvalRequest->workflow->name,
                    'code' => $approvalRequest->workflow->code,
                    'version' => $approvalRequest->workflowVersion->version,
                ],
                'requester' => [
                    'id' => $approvalRequest->requester->id,
                    'name' => $approvalRequest->requester->name,
                    'email' => $approvalRequest->requester->email,
                ],
                'department' => $approvalRequest->department === null ? null : [
                    'id' => $approvalRequest->department->id,
                    'name' => $approvalRequest->department->name,
                    'code' => $approvalRequest->department->code,
                ],
                'steps' => $approvalRequest->steps->map(fn (ApprovalRequestStep $step): array => [
                    'id' => $step->id,
                    'name' => $step->name,
                    'position' => $step->position,
                    'status' => $step->status->value,
                    'completion_rule' => $step->completion_rule->value,
                    'due_at' => $step->due_at?->toDateTimeString(),
                    'escalated_at' => $step->escalated_at?->toDateTimeString(),
                    'resolved_approvers' => $step->resolved_approvers,
                    'decisions' => $step->decisions->map(fn (ApprovalDecision $decision): array => [
                        'id' => $decision->id,
                        'decision' => $decision->decision->value,
                        'comment' => $decision->comment,
                        'actor' => $decision->actor->name,
                        'created_at' => $decision->created_at?->toDateTimeString(),
                    ])->values(),
                ])->values(),
                'attachments' => $approvalRequest->attachments->map(fn (ApprovalAttachment $attachment): array => [
                    'id' => $attachment->id,
                    'original_name' => $attachment->original_name,
                    'size' => $attachment->size,
                ])->values(),
            ],
            'can' => [
                'approve' => $user->can('approve', $approvalRequest),
                'reject' => $user->can('reject', $approvalRequest),
                'resubmit' => $user->can('resubmit', $approvalRequest),
            ],
        ]);
    }

    public function resubmit(Request $request, ApprovalRequest $approvalRequest, ApprovalEngine $engine): RedirectResponse
    {
        $this->authorize('resubmit', $approvalRequest);

        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $resubmitted = $engine->resubmit($user, $approvalRequest);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Approval request resubmitted.')]);

        return to_route('approvals.show', $resubmitted);
    }

    /**
     * @return list<array{id: int, name: string, code: string}>
     */
    private function departmentOptions(User $user, AccessScopeService $accessScopeService): array
    {
        $departments = $accessScopeService->departmentsFor($user);

        if ($departments->isEmpty()) {
            $departments = Department::query()->notArchived()->orderBy('path')->orderBy('name')->get();
        }

        return array_values($departments->map(fn (Department $department): array => [
            'id' => $department->id,
            'name' => $department->name,
            'code' => $department->code,
        ])->all());
    }

    private function storeUploadedAttachments(StoreApprovalRequestRequest $request, ApprovalRequest $approvalRequest, User $user): void
    {
        $attachments = $request->file('attachments');

        if ($attachments === null) {
            return;
        }

        foreach (is_array($attachments) ? $attachments : [$attachments] as $file) {
            $this->storeAttachment($approvalRequest, $user, $file);
        }
    }

    private function storeAttachment(ApprovalRequest $approvalRequest, User $user, UploadedFile $file): void
    {
        $path = $file->store('approval-attachments');

        ApprovalAttachment::query()->create([
            'approval_request_id' => $approvalRequest->id,
            'uploaded_by' => $user->id,
            'original_name' => $file->getClientOriginalName(),
            'disk' => 'local',
            'path' => $path === false ? '' : $path,
            'mime_type' => $file->getClientMimeType(),
            'size' => $file->getSize() ?: 0,
        ]);
    }
}
