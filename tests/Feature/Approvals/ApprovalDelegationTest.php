<?php

use App\Features\Approvals\Models\ApprovalDelegation;
use App\Features\Approvals\Services\ApprovalEngine;
use App\Shared\Enums\ApprovalRequestStatus;
use App\Shared\Enums\ApprovalRequestType;
use App\Shared\Enums\SystemRole;
use Illuminate\Validation\ValidationException;

test('an active delegate can approve on behalf of the assigned approver', function () {
    seedAccessControl();

    $requester = userWithRole(SystemRole::Employee->value);
    $approver = userWithRole(SystemRole::DepartmentManager->value);
    $delegate = userWithRole(SystemRole::HrManager->value);

    publishedApprovalWorkflow([
        [
            'name' => 'Manager review',
            'approvers' => [['user_id' => $approver->id]],
        ],
    ]);

    ApprovalDelegation::factory()->create([
        'delegator_id' => $approver->id,
        'delegate_id' => $delegate->id,
        'starts_at' => now()->subHour(),
        'ends_at' => now()->addDay(),
    ]);

    $request = app(ApprovalEngine::class)->submit($requester, [
        'request_type' => ApprovalRequestType::Leave->value,
        'title' => 'Delegated leave',
    ]);

    app(ApprovalEngine::class)->approve($delegate, $request, 'Covering while away');

    expect($request->fresh()->status)->toBe(ApprovalRequestStatus::Approved);
    $this->assertDatabaseHas('approval_decisions', [
        'approval_request_id' => $request->id,
        'actor_id' => $delegate->id,
        'on_behalf_of_id' => $approver->id,
    ]);
});

test('expired delegations cannot be used to approve a request', function () {
    seedAccessControl();

    $requester = userWithRole(SystemRole::Employee->value);
    $approver = userWithRole(SystemRole::DepartmentManager->value);
    $delegate = userWithRole(SystemRole::HrManager->value);

    publishedApprovalWorkflow([
        [
            'name' => 'Manager review',
            'approvers' => [['user_id' => $approver->id]],
        ],
    ]);

    ApprovalDelegation::factory()->expired()->create([
        'delegator_id' => $approver->id,
        'delegate_id' => $delegate->id,
    ]);

    $request = app(ApprovalEngine::class)->submit($requester, [
        'request_type' => ApprovalRequestType::Leave->value,
        'title' => 'Expired delegation',
    ]);

    expect(fn () => app(ApprovalEngine::class)->approve($delegate, $request))
        ->toThrow(ValidationException::class);
});

test('users with delegate permission can create a delegation', function () {
    seedAccessControl();

    $manager = userWithRole(SystemRole::DepartmentManager->value);
    $delegate = userWithRole(SystemRole::TeamLeader->value);

    $this->actingAs($manager)
        ->post(route('approvals.delegations.store'), [
            'delegate_id' => $delegate->id,
            'starts_at' => now()->toDateTimeString(),
            'ends_at' => now()->addDay()->toDateTimeString(),
            'reason' => 'On leave',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('approval_delegations', [
        'delegator_id' => $manager->id,
        'delegate_id' => $delegate->id,
    ]);
    $this->assertDatabaseHas('audit_logs', [
        'action' => 'approval.delegation.created',
        'actor_id' => $manager->id,
    ]);
});
