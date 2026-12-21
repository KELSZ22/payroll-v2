<?php

use App\Features\Approvals\Models\ApprovalRequest;
use App\Features\Approvals\Models\ApprovalWorkflow;
use App\Features\Approvals\Services\ApprovalEngine;
use App\Shared\Enums\ApprovalCompletionRule;
use App\Shared\Enums\ApprovalRequestType;
use App\Shared\Enums\ApprovalVersionStatus;
use App\Shared\Enums\SystemRole;
use Inertia\Testing\AssertableInertia;

test('system administrators can create and publish a workflow', function () {
    seedAccessControl();

    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $approver = userWithRole(SystemRole::DepartmentManager->value);

    $this->actingAs($admin)
        ->post(route('approvals.workflows.store'), [
            'name' => 'Overtime approval',
            'code' => 'OT-DEFAULT',
            'request_type' => ApprovalRequestType::Overtime->value,
            'prevent_self_approval' => true,
            'steps' => [
                [
                    'name' => 'Manager review',
                    'completion_rule' => ApprovalCompletionRule::Any->value,
                    'required_permission' => 'approvals.approve',
                    'approvers' => [
                        [
                            'approver_type' => 'user',
                            'user_id' => $approver->id,
                        ],
                    ],
                ],
            ],
        ])
        ->assertRedirect();

    $workflow = ApprovalWorkflow::query()->where('code', 'OT-DEFAULT')->first();

    expect($workflow)->not->toBeNull();

    $this->actingAs($admin)
        ->post(route('approvals.workflows.publish', $workflow))
        ->assertRedirect(route('approvals.workflows.show', $workflow));

    expect($workflow?->fresh()->publishedVersion?->status)->toBe(ApprovalVersionStatus::Published);
    $this->assertDatabaseHas('audit_logs', [
        'action' => 'approval.workflow.published',
        'actor_id' => $admin->id,
    ]);
});

test('publishing a new version does not change in-progress requests', function () {
    seedAccessControl();

    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $requester = userWithRole(SystemRole::Employee->value);
    $approver = userWithRole(SystemRole::DepartmentManager->value);

    $workflow = publishedApprovalWorkflow([
        [
            'name' => 'Original manager review',
            'approvers' => [['user_id' => $approver->id]],
        ],
    ]);

    $request = app(ApprovalEngine::class)->submit($requester, [
        'request_type' => ApprovalRequestType::Leave->value,
        'title' => 'Versioned leave',
    ]);

    $this->actingAs($admin)
        ->put(route('approvals.workflows.update', $workflow), [
            'name' => $workflow->name,
            'prevent_self_approval' => true,
            'steps' => [
                [
                    'name' => 'Replacement review',
                    'completion_rule' => ApprovalCompletionRule::Any->value,
                    'required_permission' => 'approvals.approve',
                    'approvers' => [
                        [
                            'approver_type' => 'user',
                            'user_id' => $approver->id,
                        ],
                    ],
                ],
            ],
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->post(route('approvals.workflows.publish', $workflow))
        ->assertRedirect();

    $request->refresh();

    expect($request->workflowVersion->version)->toBe(1);
    expect($request->steps()->first()?->name)->toBe('Original manager review');
    expect($workflow->fresh()->publishedVersion?->version)->toBe(2);
    expect(ApprovalRequest::query()->find($request->id)?->workflow_snapshot['version'] ?? null)->toBe(1);
});

test('draft safety changes activate only on publishing and cannot weaken existing requests', function () {
    seedAccessControl();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $requester = userWithRole(SystemRole::Employee->value);
    $requester->givePermissionTo('approvals.approve');
    $approver = userWithRole(SystemRole::SystemAdministrator->value);
    $workflow = publishedApprovalWorkflow([
        ['name' => 'First review', 'prevent_self_approval' => false, 'approvers' => [['user_id' => $approver->id]]],
        ['name' => 'Second review', 'prevent_self_approval' => false, 'approvers' => [['user_id' => $requester->id], ['user_id' => $approver->id]]],
    ], ['prevent_self_approval' => true]);
    $engine = app(ApprovalEngine::class);
    $original = $engine->submit($requester, ['request_type' => 'leave', 'title' => 'Protected original']);
    $payload = ['name' => $workflow->name, 'prevent_self_approval' => false, 'require_separation_of_duties' => false,
        'steps' => [['name' => 'Draft review', 'completion_rule' => 'any', 'prevent_self_approval' => false,
            'approvers' => [['approver_type' => 'user', 'user_id' => $requester->id], ['approver_type' => 'user', 'user_id' => $approver->id]]]]];
    $this->actingAs($admin)->put(route('approvals.workflows.update', $workflow), $payload)->assertRedirect()->assertSessionHasNoErrors();
    $whileDraft = $engine->submit($requester, ['request_type' => 'leave', 'title' => 'Uses published settings']);
    expect($whileDraft->workflow_snapshot['prevent_self_approval'])->toBeTrue();
    expect($workflow->fresh()->prevent_self_approval)->toBeTrue();
    $this->post(route('approvals.workflows.publish', $workflow))->assertRedirect()->assertSessionHasNoErrors();
    $afterPublish = $engine->submit($requester, ['request_type' => 'leave', 'title' => 'Uses new published settings']);
    expect($afterPublish->workflow_snapshot['prevent_self_approval'])->toBeFalse();
    expect($original->workflow_snapshot['prevent_self_approval'])->toBeTrue();
    $engine->approve($approver, $original);
    $this->actingAs($requester)->post(route('approvals.approve', $original))->assertForbidden();
    expect($original->fresh()->status->value)->toBe('pending');
});

test('visual workflow submissions preserve stage ordering all conditions parallel approvers and escalation settings', function () {
    seedAccessControl();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $first = userWithRole(SystemRole::DepartmentManager->value);
    $second = userWithRole(SystemRole::HrManager->value);
    $this->actingAs($admin)->post(route('approvals.workflows.store'), [
        'name' => 'Visual payroll automation', 'code' => 'VISUAL-APPROVAL', 'request_type' => 'overtime', 'prevent_self_approval' => true,
        'steps' => [
            ['name' => 'Parallel review', 'completion_rule' => 'all', 'deadline_hours' => 24, 'escalate_to_role' => SystemRole::HrDirector->value,
                'conditions' => [['field' => 'amount', 'operator' => 'gte', 'value' => 100], ['field' => 'amount', 'operator' => 'lt', 'value' => 1000]],
                'approvers' => [['approver_type' => 'user', 'user_id' => $first->id], ['approver_type' => 'user', 'user_id' => $second->id]]],
            ['name' => 'Final review', 'completion_rule' => 'any', 'approvers' => [['approver_type' => 'role', 'role_name' => SystemRole::FinanceDirector->value]]],
        ],
    ])->assertRedirect()->assertSessionHasNoErrors();
    $workflow = ApprovalWorkflow::query()->where('code', 'VISUAL-APPROVAL')->firstOrFail();
    $steps = $workflow->draftVersion->steps()->with('approvers')->get();
    expect($steps->pluck('name')->all())->toBe(['Parallel review', 'Final review']);
    expect($steps[0]->conditions)->toHaveCount(2);
    expect($steps[0]->approvers)->toHaveCount(2);
    expect($steps[0]->deadline_hours)->toBe(24);
    expect($steps[0]->escalate_to_role)->toBe(SystemRole::HrDirector->value);
    $this->get(route('approvals.workflows.show', $workflow))->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->has('workflow.versions.0.steps.0.conditions', 2));
});

test('workflows reject missing concrete approvers invalid escalation roles and non scalar conditions', function () {
    seedAccessControl();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $this->actingAs($admin)->post(route('approvals.workflows.store'), [
        'name' => 'Invalid workflow', 'code' => 'INVALID-VISUAL', 'request_type' => 'leave',
        'steps' => [['name' => 'Incomplete review', 'completion_rule' => 'any', 'escalate_to_role' => 'Missing role',
            'conditions' => [['field' => 'amount', 'operator' => 'gte', 'value' => ['invalid']]],
            'approvers' => [['approver_type' => 'user']]]],
    ])->assertSessionHasErrors(['steps.0.approvers.0.user_id', 'steps.0.escalate_to_role', 'steps.0.conditions.0.value']);
    expect(ApprovalWorkflow::query()->where('code', 'INVALID-VISUAL')->exists())->toBeFalse();
});

test('publishing without a new draft does not silently create another version', function () {
    seedAccessControl();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $workflow = publishedApprovalWorkflow([['approvers' => [['user_id' => $admin->id]]]]);
    $this->actingAs($admin)->post(route('approvals.workflows.publish', $workflow))->assertSessionHasErrors('version');
    expect($workflow->versions()->count())->toBe(1);
});
