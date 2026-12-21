<?php

use App\Features\Approvals\Services\ApprovalEngine;
use App\Features\Departments\Models\Department;
use App\Shared\Enums\ApprovalRequestType;
use App\Shared\Enums\SystemRole;
use Illuminate\Validation\ValidationException;

test('guests are redirected from approval pages', function () {
    $this->get(route('approvals.index'))
        ->assertRedirect(route('login'));
});

test('employees can open their approval inbox', function () {
    seedAccessControl();

    $this->actingAs(userWithRole(SystemRole::Employee->value))
        ->get(route('approvals.index'))
        ->assertOk();
});

test('employees cannot manage approval workflows', function () {
    seedAccessControl();

    $this->actingAs(userWithRole(SystemRole::Employee->value))
        ->get(route('approvals.workflows.create'))
        ->assertForbidden();
});

test('requesters cannot approve their own protected request', function () {
    seedAccessControl();

    $requester = userWithRole(SystemRole::DepartmentManager->value);
    $requester->givePermissionTo('approvals.create');
    $otherApprover = userWithRole(SystemRole::HrManager->value);

    publishedApprovalWorkflow([
        [
            'name' => 'Manager review',
            'approvers' => [
                ['user_id' => $requester->id],
                ['user_id' => $otherApprover->id],
            ],
        ],
    ]);

    $approvalRequest = app(ApprovalEngine::class)->submit($requester, [
        'request_type' => ApprovalRequestType::Leave->value,
        'title' => 'Self approval attempt',
    ]);

    $this->actingAs($requester)
        ->post(route('approvals.approve', $approvalRequest), [
            'comment' => 'Approving my own request',
        ])
        ->assertForbidden();
});

test('unassigned users cannot approve a pending request', function () {
    seedAccessControl();

    $requester = userWithRole(SystemRole::Employee->value);
    $approver = userWithRole(SystemRole::DepartmentManager->value);
    $outsider = userWithRole(SystemRole::HrManager->value);

    publishedApprovalWorkflow([
        [
            'name' => 'Manager review',
            'approvers' => [['user_id' => $approver->id]],
        ],
    ]);

    $approvalRequest = app(ApprovalEngine::class)->submit($requester, [
        'request_type' => ApprovalRequestType::Leave->value,
        'title' => 'Assigned leave',
    ]);

    $this->actingAs($outsider)
        ->post(route('approvals.approve', $approvalRequest), [
            'comment' => 'Not my step',
        ])
        ->assertForbidden();
});

test('payroll preparers cannot release the same run they prepared', function () {
    seedAccessControl();

    $preparer = userWithRole(SystemRole::PayrollManager->value);
    $preparer->givePermissionTo('payroll.release');
    $releaser = userWithRole(SystemRole::FinanceDirector->value);
    $department = Department::query()->where('code', 'FIN-PAY')->firstOrFail();

    publishedApprovalWorkflow([
        [
            'name' => 'Payroll manager approval',
            'required_permission' => 'payroll.approve',
            'approvers' => [['user_id' => $preparer->id]],
        ],
        [
            'name' => 'Payroll release',
            'required_permission' => 'payroll.release',
            'approvers' => [
                ['user_id' => $preparer->id],
                ['user_id' => $releaser->id],
            ],
        ],
    ], [
        'request_type' => ApprovalRequestType::PayrollRun,
        'require_separation_of_duties' => true,
        'prevent_self_approval' => true,
    ]);

    $officer = userWithRole(SystemRole::PayrollOfficer->value);
    $approvalRequest = app(ApprovalEngine::class)->submit($officer, [
        'request_type' => ApprovalRequestType::PayrollRun->value,
        'title' => 'March payroll',
        'department_id' => $department->id,
    ]);

    app(ApprovalEngine::class)->approve($preparer, $approvalRequest);

    expect(fn () => app(ApprovalEngine::class)->approve($preparer, $approvalRequest->fresh()))
        ->toThrow(ValidationException::class);

    app(ApprovalEngine::class)->approve($releaser, $approvalRequest->fresh());

    expect($approvalRequest->fresh()->status->value)->toBe('approved');
});

test('approval pages render for authorized users', function (string $route) {
    seedAccessControl();

    $this->actingAs(userWithRole(SystemRole::SystemAdministrator->value))
        ->get(route($route))
        ->assertOk();
})->with([
    'approvals.index',
    'approvals.pending',
    'approvals.history',
    'approvals.create',
    'approvals.workflows.index',
    'approvals.workflows.create',
    'approvals.delegations.index',
]);
