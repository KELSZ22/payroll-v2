<?php

namespace App\Features\Approvals\Controllers;

use App\Features\Approvals\Models\ApprovalRequest;
use App\Features\Approvals\Requests\DecideApprovalRequestRequest;
use App\Features\Approvals\Services\ApprovalEngine;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ApprovalDecisionController extends Controller
{
    public function approve(DecideApprovalRequestRequest $request, ApprovalRequest $approvalRequest, ApprovalEngine $engine): RedirectResponse
    {
        $approvalRequest->load('steps');
        $this->authorize('approve', $approvalRequest);

        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $engine->approve(
            $user,
            $approvalRequest,
            $request->filled('comment') ? $request->string('comment')->toString() : null,
            $request->filled('idempotency_key') ? $request->string('idempotency_key')->toString() : null,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Request approved.')]);

        return back();
    }

    public function reject(DecideApprovalRequestRequest $request, ApprovalRequest $approvalRequest, ApprovalEngine $engine): RedirectResponse
    {
        $approvalRequest->load('steps');
        $this->authorize('reject', $approvalRequest);

        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $engine->reject(
            $user,
            $approvalRequest,
            $request->filled('comment') ? $request->string('comment')->toString() : null,
            $request->filled('idempotency_key') ? $request->string('idempotency_key')->toString() : null,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Request rejected.')]);

        return back();
    }
}
