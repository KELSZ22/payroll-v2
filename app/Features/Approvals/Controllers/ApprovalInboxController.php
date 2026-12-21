<?php

namespace App\Features\Approvals\Controllers;

use App\Features\Approvals\Models\ApprovalRequest;
use App\Features\Approvals\Services\ApprovalQueryService;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ApprovalInboxController extends Controller
{
    public function index(Request $request, ApprovalQueryService $approvals): Response
    {
        $this->authorize('viewAny', ApprovalRequest::class);

        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return Inertia::render('approvals/index', [
            'requests' => $approvals->mine($user)->through(fn (ApprovalRequest $approvalRequest): array => $this->serializeListItem($approvalRequest)),
            'can' => [
                'create' => $user->can('create', ApprovalRequest::class),
                'manageWorkflows' => $user->can('approvals.manage-workflows'),
                'delegate' => $user->can('approvals.delegate'),
            ],
        ]);
    }

    public function pending(Request $request, ApprovalQueryService $approvals): Response
    {
        $this->authorize('viewAny', ApprovalRequest::class);

        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return Inertia::render('approvals/pending', [
            'requests' => $approvals->pendingFor($user)->through(fn (ApprovalRequest $approvalRequest): array => $this->serializeListItem($approvalRequest)),
        ]);
    }

    public function history(Request $request, ApprovalQueryService $approvals): Response
    {
        $this->authorize('viewAny', ApprovalRequest::class);

        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return Inertia::render('approvals/history', [
            'requests' => $approvals->history($user)->through(fn (ApprovalRequest $approvalRequest): array => $this->serializeListItem($approvalRequest)),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeListItem(ApprovalRequest $approvalRequest): array
    {
        return [
            'id' => $approvalRequest->id,
            'title' => $approvalRequest->title,
            'request_type' => $approvalRequest->request_type->value,
            'request_type_label' => $approvalRequest->request_type->label(),
            'status' => $approvalRequest->status->value,
            'amount' => $approvalRequest->amount,
            'submitted_at' => $approvalRequest->submitted_at?->toDateTimeString(),
            'department' => $approvalRequest->department === null ? null : [
                'id' => $approvalRequest->department->id,
                'name' => $approvalRequest->department->name,
                'code' => $approvalRequest->department->code,
            ],
            'requester' => $approvalRequest->relationLoaded('requester') ? [
                'id' => $approvalRequest->requester->id,
                'name' => $approvalRequest->requester->name,
            ] : null,
            'workflow' => $approvalRequest->relationLoaded('workflow') ? [
                'id' => $approvalRequest->workflow->id,
                'name' => $approvalRequest->workflow->name,
            ] : null,
        ];
    }
}
