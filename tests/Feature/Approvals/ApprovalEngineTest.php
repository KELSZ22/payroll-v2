<?php

use App\Features\Approvals\Models\ApprovalRequest;
use App\Features\Approvals\Services\ApprovalEngine;
use App\Features\Departments\Models\Department;
use App\Shared\Enums\ApprovalCompletionRule;
use App\Shared\Enums\ApprovalRequestStatus;
use App\Shared\Enums\ApprovalRequestType;
use App\Shared\Enums\ApprovalStepStatus;
use App\Shared\Enums\SystemRole;
use Illuminate\Validation\ValidationException;

test('a sequential workflow advances only after the current step is approved', function () {
    seedAccessControl();

    $requester = userWithRole(SystemRole::Employee->value);
    $firstApprover = userWithRole(SystemRole::TeamLeader->value);
    $secondApprover = userWithRole(SystemRole::DepartmentManager->value);
    $department = Department::query()->where('code', 'IT')->firstOrFail();

    publishedApprovalWorkflow([
        [
            'name' => 'Team leader',
            'approvers' => [['user_id' => $firstApprover->id]],
        ],
        [
            'name' => 'Department manager',
            'approvers' => [['user_id' => $secondApprover->id]],
        ],
    ]);

    $engine = app(ApprovalEngine::class);
    $request = $engine->submit($requester, [
        'request_type' => ApprovalRequestType::Leave->value,
        'title' => 'Annual leave',
        'department_id' => $department->id,
    ]);

    expect($request->current_position)->toBe(1);

    $engine->approve($firstApprover, $request, 'Looks good');
    $request->refresh();

    expect($request->status)->toBe(ApprovalRequestStatus::Pending);
    expect($request->current_position)->toBe(2);
    expect($request->steps()->where('position', 1)->first()?->status)->toBe(ApprovalStepStatus::Approved);

    $engine->approve($secondApprover, $request->fresh());

    expect($request->fresh()->status)->toBe(ApprovalRequestStatus::Approved);
    $this->assertDatabaseHas('audit_logs', [
        'action' => 'approval.approved',
        'actor_id' => $secondApprover->id,
    ]);
});

test('a parallel step waits until every assigned approver has approved', function () {
    seedAccessControl();

    $requester = userWithRole(SystemRole::Employee->value);
    $firstApprover = userWithRole(SystemRole::DepartmentManager->value);
    $secondApprover = userWithRole(SystemRole::HrManager->value);

    publishedApprovalWorkflow([
        [
            'name' => 'Joint review',
            'completion_rule' => ApprovalCompletionRule::All,
            'approvers' => [
                ['user_id' => $firstApprover->id],
                ['user_id' => $secondApprover->id],
            ],
        ],
    ]);

    $engine = app(ApprovalEngine::class);
    $request = $engine->submit($requester, [
        'request_type' => ApprovalRequestType::Leave->value,
        'title' => 'Parallel leave',
    ]);

    $engine->approve($firstApprover, $request);

    expect($request->fresh()->status)->toBe(ApprovalRequestStatus::Pending);

    $engine->approve($secondApprover, $request->fresh());

    expect($request->fresh()->status)->toBe(ApprovalRequestStatus::Approved);
});

test('conditional steps are skipped when the amount is below the threshold', function () {
    seedAccessControl();

    $requester = userWithRole(SystemRole::Employee->value);
    $manager = userWithRole(SystemRole::DepartmentManager->value);
    $finance = userWithRole(SystemRole::FinanceDirector->value);

    publishedApprovalWorkflow([
        [
            'name' => 'Manager review',
            'approvers' => [['user_id' => $manager->id]],
        ],
        [
            'name' => 'Finance review',
            'conditions' => [
                ['field' => 'amount', 'operator' => 'gte', 'value' => 10000],
            ],
            'approvers' => [['user_id' => $finance->id]],
        ],
    ], [
        'request_type' => ApprovalRequestType::Reimbursement,
    ]);

    $request = app(ApprovalEngine::class)->submit($requester, [
        'request_type' => ApprovalRequestType::Reimbursement->value,
        'title' => 'Small reimbursement',
        'amount' => 250,
    ]);

    expect($request->steps()->where('position', 2)->first()?->status)->toBe(ApprovalStepStatus::Skipped);

    app(ApprovalEngine::class)->approve($manager, $request);

    expect($request->fresh()->status)->toBe(ApprovalRequestStatus::Approved);
});

test('rejection allows the requester to resubmit a new request', function () {
    seedAccessControl();

    $requester = userWithRole(SystemRole::Employee->value);
    $approver = userWithRole(SystemRole::DepartmentManager->value);

    publishedApprovalWorkflow([
        [
            'name' => 'Manager review',
            'approvers' => [['user_id' => $approver->id]],
        ],
    ]);

    $engine = app(ApprovalEngine::class);
    $request = $engine->submit($requester, [
        'request_type' => ApprovalRequestType::Leave->value,
        'title' => 'Rejected leave',
    ]);

    $engine->reject($approver, $request, 'Need more detail');

    expect($request->fresh()->status)->toBe(ApprovalRequestStatus::Rejected);

    $resubmitted = $engine->resubmit($requester, $request->fresh());

    expect($resubmitted->id)->not->toBe($request->id);
    expect($resubmitted->resubmitted_from_id)->toBe($request->id);
    expect($resubmitted->status)->toBe(ApprovalRequestStatus::Pending);
    expect(ApprovalRequest::query()->count())->toBe(2);
});

test('duplicate approvals from the same actor are rejected', function () {
    seedAccessControl();

    $requester = userWithRole(SystemRole::Employee->value);
    $firstApprover = userWithRole(SystemRole::DepartmentManager->value);
    $secondApprover = userWithRole(SystemRole::HrManager->value);

    publishedApprovalWorkflow([
        [
            'name' => 'Joint review',
            'completion_rule' => ApprovalCompletionRule::All,
            'approvers' => [
                ['user_id' => $firstApprover->id],
                ['user_id' => $secondApprover->id],
            ],
        ],
    ]);

    $engine = app(ApprovalEngine::class);
    $request = $engine->submit($requester, [
        'request_type' => ApprovalRequestType::Leave->value,
        'title' => 'Duplicate check',
    ]);

    $engine->approve($firstApprover, $request, null, 'decision-1');

    expect(fn () => $engine->approve($firstApprover, $request->fresh(), null, 'decision-1'))
        ->not->toThrow(Exception::class);

    expect(fn () => $engine->approve($firstApprover, $request->fresh()))
        ->toThrow(ValidationException::class);
});
