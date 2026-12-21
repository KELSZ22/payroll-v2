<?php

use App\Features\Approvals\Models\ApprovalStep;
use App\Features\Approvals\Models\ApprovalStepApprover;
use App\Features\Approvals\Models\ApprovalWorkflow;
use App\Features\Approvals\Models\ApprovalWorkflowVersion;
use App\Features\Employees\Models\Employee;
use App\Features\Payroll\Models\PayrollEntry;
use App\Features\Payroll\Models\PayrollRun;
use App\Features\Payroll\Services\PayrollCalculator;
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

/** @param array<string, mixed> $overrides */
function insightEntry(PayrollRun $run, array $overrides = [], ?Employee $employee = null): PayrollEntry
{
    $employee ??= Employee::factory()->create();
    $day = array_replace(['attendance_id' => 100, 'work_date' => $run->period_end->toDateString(), 'compensation_rate_id' => 100,
        'regular_minutes' => 480, 'overtime_minutes' => 0, 'hourly_rate_minor' => 10000, 'overtime_multiplier_bps' => 12500], $overrides['day'] ?? []);
    $adjustments = $overrides['adjustments'] ?? [];
    $totals = app(PayrollCalculator::class)->calculate([$day], $adjustments);
    $entry = PayrollEntry::factory()->create(['payroll_run_id' => $run->id, 'employee_id' => $employee->id,
        'snapshot' => ['version' => 'hourly-v1', 'currency' => $run->currency, 'employee' => $employee->only(['first_name', 'last_name', 'employee_number']),
            'department' => $run->department->only(['name', 'code']), 'days' => [$day], 'adjustments' => $adjustments, 'totals' => $totals],
        ...array_intersect_key($totals, array_flip(['gross_minor', 'deductions_minor', 'net_minor'])),
    ]);
    $run->update(['calculation_version' => 'hourly-v1', 'gross_minor' => $run->entries()->sum('gross_minor'),
        'deductions_minor' => $run->entries()->sum('deductions_minor'), 'net_minor' => $run->entries()->sum('net_minor')]);

    return $entry;
}
