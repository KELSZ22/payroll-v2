<?php

use App\Features\AccessControl\Models\AccessScopeAssignment;
use App\Features\Compensation\Models\CompensationRate;
use App\Features\Departments\Models\Department;
use App\Features\Departments\Models\DepartmentAssignment;
use App\Features\Employees\Models\Employee;
use App\Features\Payroll\Models\PayrollEntry;
use App\Features\Payroll\Models\PayrollRun;
use App\Shared\Enums\AccessScopeType;
use App\Shared\Enums\SystemRole;
use Inertia\Testing\AssertableInertia as Assert;

test('department analytics include released runs only and keep currencies separate', function () {
    seedAccessControl();
    $this->freezeTime();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $department = Department::factory()->create();
    $usd = PayrollRun::factory()->create(['department_id' => $department->id, 'currency' => 'USD', 'status' => 'released']);
    $php = PayrollRun::factory()->create(['department_id' => $department->id, 'currency' => 'PHP', 'status' => 'released']);
    $draft = PayrollRun::factory()->create(['department_id' => $department->id]);
    $cancelled = PayrollRun::factory()->create(['department_id' => $department->id, 'status' => 'cancelled']);
    foreach ([$usd, $php, $draft, $cancelled] as $run) {
        insightEntry($run);
    }
    $this->actingAs($admin)->get(route('analytics.index'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('analytics/index')->where('analytics.run_count', 2)->has('analytics.totals', 2)
        ->where('analytics.totals.0.currency', 'USD')->where('analytics.totals.0.gross_minor', 80000)
        ->where('analytics.totals.1.currency', 'PHP')->where('analytics.totals.1.gross_minor', 80000));
});

test('analytics date and department filters exclude unrelated runs', function () {
    seedAccessControl();
    $this->freezeTime();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $run = PayrollRun::factory()->create(['status' => 'released', 'period_start' => '2026-01-01', 'period_end' => '2026-01-15']);
    insightEntry($run);
    $this->actingAs($admin)->get(route('analytics.index', ['from' => '2026-02-01', 'to' => '2026-03-01']))->assertInertia(fn (Assert $page) => $page->where('analytics.run_count', 0));
    $this->get(route('analytics.index', ['department_id' => Department::factory()->create()->id]))->assertInertia(fn (Assert $page) => $page->where('analytics.run_count', 0));
    $this->get(route('analytics.index', ['from' => '2020-01-01', 'to' => '2026-01-01']))->assertSessionHasErrors('to');
});

test('time machine replays saved inputs after employee details and current rates change', function () {
    seedAccessControl();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $run = PayrollRun::factory()->create(['status' => 'released']);
    $entry = insightEntry($run);
    $savedName = $entry->employee->first_name;
    $entry->employee->update(['first_name' => 'Changed']);
    CompensationRate::factory()->approved()->create(['employee_id' => $entry->employee_id, 'hourly_rate_minor' => 99999]);
    $this->actingAs($admin)->get(route('analytics.replay', $run))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('analytics/replay')->where('history.entries.0.employee.first_name', $savedName)
        ->where('history.entries.0.replay.matches', true)->where('history.entries.0.replay.totals.net_minor', 80000));
    $this->assertDatabaseHas('payroll_entries', ['id' => $entry->id, 'net_minor' => 80000]);
});

test('time machine comparisons include employees added and removed from a run', function () {
    seedAccessControl();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $selected = PayrollRun::factory()->create(['status' => 'released']);
    $other = PayrollRun::factory()->create(['department_id' => $selected->department_id, 'status' => 'released']);
    $current = insightEntry($selected);
    insightEntry($other, ['day' => ['hourly_rate_minor' => 5000]], $current->employee);
    insightEntry($other, ['day' => ['attendance_id' => 101]]);
    $added = insightEntry($selected, ['day' => ['attendance_id' => 102]]);
    $this->actingAs($admin)->get(route('analytics.replay', ['payrollRun' => $selected->id, 'compare_id' => $other->id]))->assertInertia(fn (Assert $page) => $page
        ->where('history.net_delta_minor', 40000)->where('history.entries.0.net_delta_minor', 40000)
        ->where('history.entries.1.comparison_net_minor', null)->has('history.comparison_only', 1));
});

test('unknown or inconsistent snapshot versions are reported instead of replayed with current assumptions', function () {
    seedAccessControl();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $run = PayrollRun::factory()->create(['status' => 'cancelled']);
    PayrollEntry::factory()->create(['payroll_run_id' => $run->id, 'snapshot' => ['version' => 'future-version']]);
    $this->actingAs($admin)->get(route('analytics.replay', $run))->assertInertia(fn (Assert $page) => $page
        ->where('history.entries.0.replay.supported', false)->where('history.entries.0.replay.matches', false));
    $this->get(route('analytics.timeline'))->assertInertia(fn (Assert $page) => $page->has('runs.data', 1));
});

test('cross currency comparisons are rejected', function () {
    seedAccessControl();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $usd = PayrollRun::factory()->create(['currency' => 'USD']);
    $php = PayrollRun::factory()->create(['currency' => 'PHP']);
    $this->actingAs($admin)->get(route('analytics.replay', ['payrollRun' => $usd->id, 'compare_id' => $php->id]))->assertSessionHasErrors('compare_id');
});

test('department scopes protect aggregate filters timeline replay and comparison targets', function () {
    seedAccessControl();
    $actor = userWithRole(SystemRole::SystemAdministrator->value);
    $visible = PayrollRun::factory()->create(['status' => 'released']);
    $hidden = PayrollRun::factory()->create(['status' => 'released']);
    insightEntry($visible);
    insightEntry($hidden);
    $scope = AccessScopeAssignment::factory()->create(['user_id' => $actor->id, 'scope_type' => AccessScopeType::SpecificDepartments]);
    $scope->departments()->attach($visible->department_id);
    $this->actingAs($actor)->get(route('analytics.index'))->assertInertia(fn (Assert $page) => $page->where('analytics.run_count', 1));
    $this->get(route('analytics.timeline'))->assertInertia(fn (Assert $page) => $page->has('runs.data', 1)->where('runs.data.0.id', $visible->id));
    $this->get(route('analytics.replay', $hidden))->assertForbidden();
    $this->get(route('analytics.replay', ['payrollRun' => $visible->id, 'compare_id' => $hidden->id]))->assertForbidden();
    $this->get(route('analytics.index', ['department_id' => $hidden->department_id]))->assertForbidden();
});

test('workforce counts follow historical assignment boundaries without summing secondary assignments into primary headcount', function () {
    seedAccessControl();
    $this->freezeTime();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $department = Department::factory()->create();
    $employee = Employee::factory()->create(['hired_on' => '2026-01-01']);
    DepartmentAssignment::factory()->for($employee)->create(['department_id' => $department->id, 'starts_on' => '2026-01-01', 'ends_on' => '2026-02-01', 'assignment_type' => 'primary']);
    DepartmentAssignment::factory()->create(['department_id' => $department->id, 'assignment_type' => 'secondary', 'starts_on' => '2026-01-01']);
    $this->actingAs($admin)->get(route('analytics.workforce', ['as_of' => '2026-02-01']))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('workforce', fn ($rows) => collect($rows)->firstWhere('id', $department->id)['primary_count'] === 0
            && collect($rows)->firstWhere('id', $department->id)['secondary_count'] === 1));
});

test('payroll insight pages require authentication payroll access and reports permission', function () {
    $this->get(route('analytics.index'))->assertRedirect(route('login'));
    seedAccessControl();
    $employee = userWithRole(SystemRole::Employee->value);
    $this->actingAs($employee)->get(route('analytics.index'))->assertForbidden();
    $officer = userWithRole(SystemRole::PayrollOfficer->value);
    $this->actingAs($officer)->get(route('analytics.timeline'))->assertForbidden();
});

test('malformed saved inputs produce a replay error instead of a server error', function (array $corruption) {
    seedAccessControl();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $run = PayrollRun::factory()->create(['status' => 'released']);
    $entry = insightEntry($run);
    PayrollEntry::query()->whereKey($entry->id)->update(['snapshot' => json_encode(array_replace($entry->snapshot, $corruption))]);
    $this->actingAs($admin)->get(route('analytics.replay', $run))->assertOk()->assertInertia(fn (Assert $page) => $page->where('history.entries.0.replay.supported', false));
})->with([
    'missing days' => [['days' => []]],
    'invalid workday' => [['days' => ['invalid']]],
    'untyped minutes' => [['days' => [['regular_minutes' => '480', 'overtime_minutes' => 0, 'hourly_rate_minor' => 10000, 'overtime_multiplier_bps' => 12500]]]],
    'invalid adjustment' => [['adjustments' => [['kind' => 'deduction', 'amount_minor' => '100']]]],
]);
