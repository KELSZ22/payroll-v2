<?php

use App\Features\AccessControl\Models\AccessScopeAssignment;
use App\Features\Analytics\Models\WorkforceScenario;
use App\Features\Payroll\Models\PayrollEntry;
use App\Features\Payroll\Models\PayrollRun;
use App\Shared\Enums\AccessScopeType;
use App\Shared\Enums\SystemRole;
use Inertia\Testing\AssertableInertia as Assert;

test('staffing scenarios calculate rate overtime and average headcount changes without mutating payroll', function () {
    seedAccessControl();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $run = PayrollRun::factory()->create(['status' => 'released']);
    $entry = insightEntry($run, ['day' => ['overtime_minutes' => 60]]);
    $snapshot = $entry->snapshot;
    $this->actingAs($admin)->post(route('analytics.scenarios.store'), ['name' => 'Add one employee', 'payroll_run_id' => $run->id,
        'headcount_delta' => 1, 'rate_change_percent' => 10, 'overtime_change_percent' => 100, 'result' => ['net_minor' => 1]])->assertRedirect()->assertSessionHasNoErrors();
    $scenario = WorkforceScenario::query()->firstOrFail();
    expect($scenario->result['projected']['gross_minor'])->toBe(231000);
    expect($scenario->result['projected_headcount'])->toBe(2);
    expect($scenario->result['net_delta_minor'])->toBe(138500);
    expect($entry->refresh()->snapshot)->toBe($snapshot);
    expect($run->refresh()->net_minor)->toBe(92500);
    expect($run->status)->toBe('released');
    $this->get(route('analytics.scenarios.show', $scenario))->assertOk()->assertInertia(fn (Assert $page) => $page->component('analytics/scenario')->where('scenario.result.projected.net_minor', 231000));
    $this->assertDatabaseHas('audit_logs', ['action' => 'workforce.scenario_created', 'auditable_id' => $scenario->id]);
    expect(fn () => $scenario->update(['name' => 'Overwritten']))->toThrow(RuntimeException::class);
});

test('zero change scenarios exactly reproduce baseline totals and zero headcount projects zero cost', function () {
    seedAccessControl();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $run = PayrollRun::factory()->create(['status' => 'released']);
    insightEntry($run);
    $data = ['name' => 'No change', 'payroll_run_id' => $run->id, 'headcount_delta' => 0, 'rate_change_percent' => 0, 'overtime_change_percent' => 0];
    $this->actingAs($admin)->post(route('analytics.scenarios.store'), $data)->assertRedirect()->assertSessionHasNoErrors();
    expect(WorkforceScenario::query()->firstOrFail()->result['net_delta_minor'])->toBe(0);
    $this->post(route('analytics.scenarios.store'), [...$data, 'headcount_delta' => -1])->assertRedirect()->assertSessionHasNoErrors();
    expect(WorkforceScenario::query()->latest('id')->first()->result['projected']['net_minor'])->toBe(0);
});

test('scenario bounds reject invalid headcounts unapproved baselines and impossible daily hours', function () {
    seedAccessControl();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $run = PayrollRun::factory()->create(['status' => 'calculated']);
    insightEntry($run, ['day' => ['regular_minutes' => 1000, 'overtime_minutes' => 200]]);
    $data = ['name' => 'Invalid', 'payroll_run_id' => $run->id, 'headcount_delta' => 0, 'rate_change_percent' => 0, 'overtime_change_percent' => 0];
    $this->actingAs($admin)->post(route('analytics.scenarios.store'), $data)->assertSessionHasErrors('payroll_run_id');
    $run->update(['status' => 'released']);
    $this->post(route('analytics.scenarios.store'), [...$data, 'headcount_delta' => -2])->assertSessionHasErrors('headcount_delta');
    $this->post(route('analytics.scenarios.store'), [...$data, 'overtime_change_percent' => 300])->assertSessionHasErrors('scenario');
    $this->post(route('analytics.scenarios.store'), [...$data, 'rate_change_percent' => 101])->assertSessionHasErrors('rate_change_percent');
    $this->assertDatabaseCount('workforce_scenarios', 0);
});

test('scenarios preserve fixed deductions and reject projections with negative net pay', function () {
    seedAccessControl();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $run = PayrollRun::factory()->create(['status' => 'released']);
    insightEntry($run, ['adjustments' => [['kind' => 'deduction', 'amount_minor' => 60000]]]);
    $this->actingAs($admin)->post(route('analytics.scenarios.store'), ['name' => 'Lower rate', 'payroll_run_id' => $run->id, 'headcount_delta' => 0, 'rate_change_percent' => -50, 'overtime_change_percent' => 0])->assertSessionHasErrors('scenario');
    $this->assertDatabaseCount('workforce_scenarios', 0);
});

test('a scoped user cannot create read or list scenarios from another department', function () {
    seedAccessControl();
    $actor = userWithRole(SystemRole::SystemAdministrator->value);
    $scenario = WorkforceScenario::factory()->create();
    $scope = AccessScopeAssignment::factory()->create(['user_id' => $actor->id, 'scope_type' => AccessScopeType::SpecificDepartments]);
    $this->actingAs($actor)->get(route('analytics.scenarios.show', $scenario))->assertForbidden();
    $this->get(route('analytics.workforce'))->assertInertia(fn (Assert $page) => $page->has('scenarios.data', 0)->has('baselines', 0));
    $this->post(route('analytics.scenarios.store'), ['name' => 'Forbidden', 'payroll_run_id' => $scenario->payroll_run_id, 'headcount_delta' => 0, 'rate_change_percent' => 0, 'overtime_change_percent' => 0])->assertForbidden();
});

test('auditors can inspect scenarios but cannot create simulations', function () {
    seedAccessControl();
    $auditor = userWithRole(SystemRole::Auditor->value);
    $scenario = WorkforceScenario::factory()->create();
    $this->actingAs($auditor)->get(route('analytics.scenarios.show', $scenario))->assertOk();
    $this->post(route('analytics.scenarios.store'), [])->assertForbidden();
});

test('unsupported or inconsistent baseline snapshots cannot produce a scenario', function (string $problem) {
    seedAccessControl();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $run = PayrollRun::factory()->create(['status' => 'released']);
    $entry = insightEntry($run);
    if ($problem === 'run totals') {
        $run->update(['net_minor' => 1]);
    } else {
        $snapshot = $entry->snapshot;
        $snapshot[$problem === 'version' ? 'version' : 'currency'] = $problem === 'version' ? 'unknown' : 'PHP';
        PayrollEntry::query()->whereKey($entry->id)->update(['snapshot' => json_encode($snapshot)]);
    }
    $this->actingAs($admin)->post(route('analytics.scenarios.store'), ['name' => 'Invalid baseline', 'payroll_run_id' => $run->id,
        'headcount_delta' => 0, 'rate_change_percent' => 0, 'overtime_change_percent' => 0])->assertSessionHasErrors('payroll_run_id');
    $this->assertDatabaseCount('workforce_scenarios', 0);
})->with(['version', 'run totals', 'currency']);
