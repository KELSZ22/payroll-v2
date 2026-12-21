<?php

use App\Features\Approvals\Models\ApprovalStep;
use App\Features\Approvals\Models\ApprovalStepApprover;
use App\Features\Approvals\Models\ApprovalWorkflow;
use App\Features\Approvals\Models\ApprovalWorkflowVersion;
use App\Models\User;
use App\Shared\Enums\ApprovalApproverType;
use App\Shared\Enums\ApprovalCompletionRule;
use Database\Seeders\AccessControlSeeder;
use Database\Seeders\DepartmentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function seedAccessControl(): void
{
    test()->seed([
        AccessControlSeeder::class,
        DepartmentSeeder::class,
    ]);
}

function userWithRole(string $role, array $attributes = []): User
{
    $user = User::factory()->create($attributes);
    $user->assignRole($role);

    return $user;
}

/**
 * @param  list<array<string, mixed>>  $steps
 */
function publishedApprovalWorkflow(array $steps, array $attributes = []): ApprovalWorkflow
{
    $workflow = ApprovalWorkflow::factory()->create($attributes);

    $version = ApprovalWorkflowVersion::factory()->published()->create([
        'approval_workflow_id' => $workflow->id,
        'version' => 1,
    ]);

    foreach (array_values($steps) as $index => $stepData) {
        $step = ApprovalStep::factory()->create([
            'approval_workflow_version_id' => $version->id,
            'name' => $stepData['name'] ?? 'Step '.($index + 1),
            'position' => $index + 1,
            'completion_rule' => $stepData['completion_rule'] ?? ApprovalCompletionRule::Any,
            'conditions' => $stepData['conditions'] ?? null,
            'required_permission' => $stepData['required_permission'] ?? 'approvals.approve',
            'prevent_self_approval' => $stepData['prevent_self_approval'] ?? true,
            'deadline_hours' => $stepData['deadline_hours'] ?? 48,
            'escalate_to_role' => $stepData['escalate_to_role'] ?? null,
        ]);

        foreach ($stepData['approvers'] as $approver) {
            ApprovalStepApprover::factory()->create([
                'approval_step_id' => $step->id,
                'approver_type' => $approver['approver_type'] ?? ApprovalApproverType::User,
                'user_id' => $approver['user_id'] ?? null,
                'role_name' => $approver['role_name'] ?? null,
            ]);
        }
    }

    return $workflow->fresh(['publishedVersion.steps.approvers']) ?? $workflow;
}
