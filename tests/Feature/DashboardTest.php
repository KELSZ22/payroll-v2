<?php

use App\Features\AccessControl\Models\AccessScopeAssignment;
use App\Features\Approvals\Models\ApprovalDelegation;
use App\Features\Approvals\Models\ApprovalRequest;
use App\Features\Approvals\Services\ApprovalEngine;
use App\Features\Attendance\Models\AttendanceEntry;
use App\Features\Departments\Models\Department;
use App\Features\Departments\Models\DepartmentAssignment;
use App\Features\Departments\Models\DepartmentManager;
use App\Features\Employees\Models\Employee;
use App\Features\Payroll\Models\PayrollEntry;
use App\Features\Payroll\Models\PayrollRun;
use App\Models\User;
use App\Shared\Enums\AccessScopeType;
use App\Shared\Enums\SystemRole;
use Inertia\Testing\AssertableInertia;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    seedAccessControl();

    $user = userWithRole(SystemRole::Employee->value);
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('authenticated users without dashboard permission cannot visit the dashboard', function () {
    seedAccessControl();

    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertForbidden();
});

test('dashboard metrics and payroll trends stay within the current department scope', function () {
    seedAccessControl();
    $this->travelTo('2026-06-15 12:00:00');
    $actor = userWithRole(SystemRole::SystemAdministrator->value);
    $allowed = Department::factory()->create();
    $other = Department::factory()->create();
    $scope = AccessScopeAssignment::factory()->create(['user_id' => $actor->id, 'scope_type' => AccessScopeType::SpecificDepartments]);
    $scope->departments()->attach($allowed);
    $employee = Employee::factory()->create();
    DepartmentAssignment::factory()->for($employee)->create(['department_id' => $allowed->id]);
    DepartmentAssignment::factory()->create(['department_id' => $other->id]);
    AttendanceEntry::factory()->for($employee)->approved()->create(['department_id' => $allowed->id, 'work_date' => '2026-06-01', 'regular_minutes' => 480, 'overtime_minutes' => 60]);
    AttendanceEntry::factory()->for($employee)->create(['department_id' => $allowed->id, 'work_date' => '2026-06-02']);
    AttendanceEntry::factory()->approved()->create(['department_id' => $other->id]);
    $usd = PayrollRun::factory()->create(['department_id' => $allowed->id, 'status' => 'released', 'currency' => 'USD', 'net_minor' => 80000, 'gross_minor' => 90000, 'deductions_minor' => 10000, 'calculated_at' => now()]);
    PayrollRun::factory()->create(['department_id' => $allowed->id, 'status' => 'released', 'currency' => 'PHP', 'net_minor' => 100000, 'gross_minor' => 100000, 'calculated_at' => now()]);
    PayrollRun::factory()->create(['department_id' => $allowed->id, 'status' => 'draft']);
    PayrollRun::factory()->create(['department_id' => $allowed->id, 'status' => 'cancelled', 'net_minor' => 111111]);
    PayrollRun::factory()->create(['department_id' => $other->id, 'status' => 'released', 'net_minor' => 999999]);
    $this->actingAs($actor)->get(route('dashboard'))->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->component('dashboard')->where('overview.month', '2026-06')->where('overview.workforce.active_employees', 1)
        ->where('overview.workforce.active_departments', 1)->where('overview.attendance.entries', 2)
        ->where('overview.attendance.pending', 1)->where('overview.attendance.regular_minutes', 480)
        ->where('overview.attendance.overtime_minutes', 60)->where('overview.payroll.open', 1)->where('overview.payroll.released', 2)
        ->has('overview.payroll.recent', 4)->has('overview.payroll.series', 2)
        ->where('overview.payroll.series.0.currency', 'PHP')->where('overview.payroll.series.0.months.5.net_minor', 100000)
        ->where('overview.payroll.series.1.currency', 'USD')->where('overview.payroll.series.1.months.5.net_minor', 80000));
});

test('employees receive only their own attendance requests and released payslips', function () {
    seedAccessControl();
    $this->travelTo('2026-06-15 12:00:00');
    $actor = userWithRole(SystemRole::Employee->value);
    $own = Employee::factory()->create(['user_id' => $actor->id]);
    AttendanceEntry::factory()->for($own)->approved()->create(['work_date' => '2026-06-01']);
    AttendanceEntry::factory()->for($own)->create(['work_date' => '2026-06-02']);
    AttendanceEntry::factory()->approved()->create();
    ApprovalRequest::factory()->create(['requester_id' => $actor->id]);
    ApprovalRequest::factory()->create();
    $released = PayrollRun::factory()->create(['status' => 'released']);
    $pending = PayrollRun::factory()->create(['status' => 'pending']);
    $slip = PayrollEntry::factory()->for($own)->create(['payroll_run_id' => $released->id, 'net_minor' => 80000]);
    PayrollEntry::factory()->create(['payroll_run_id' => $released->id]);
    PayrollEntry::factory()->for($own)->create(['payroll_run_id' => $pending->id]);
    $this->actingAs($actor)->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('overview.personal', true)->where('overview.payroll', null)->where('overview.approvals', null)
        ->where('overview.attendance.entries', 2)->where('overview.attendance.approved', 1)->where('overview.attendance.pending', 1)
        ->where('overview.requests.pending', 1)->has('overview.requests.recent', 1)
        ->where('overview.payslips.count', 1)->where('overview.payslips.recent.0.id', $slip->id)
        ->where('overview.actions.create_payroll', false)->where('overview.actions.create_employee', false)
        ->where('overview.actions.record_attendance', true)->where('overview.actions.analytics', false));
});

test('dashboard data is omitted when an account has only dashboard permission', function () {
    seedAccessControl();
    $actor = User::factory()->create();
    $actor->givePermissionTo('dashboard.view');
    Employee::factory()->create();
    PayrollRun::factory()->create(['status' => 'released']);
    $this->actingAs($actor)->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('overview.workforce', null)->where('overview.attendance', null)->where('overview.requests', null)
        ->where('overview.approvals', null)->where('overview.payroll', null)->where('overview.payslips.count', 0));
});

test('month selection changes payroll and attendance while keeping the six month trend aligned', function () {
    seedAccessControl();
    $this->travelTo('2026-06-15 12:00:00');
    $actor = userWithRole(SystemRole::SystemAdministrator->value);
    PayrollRun::factory()->create(['status' => 'released', 'period_start' => '2026-01-01', 'period_end' => '2026-01-31', 'net_minor' => 10000]);
    PayrollRun::factory()->create(['status' => 'released', 'period_start' => '2026-06-01', 'period_end' => '2026-06-15', 'net_minor' => 20000]);
    AttendanceEntry::factory()->create(['work_date' => '2026-01-15']);
    AttendanceEntry::factory()->count(2)->create(['work_date' => '2026-06-01']);
    $this->actingAs($actor)->get(route('dashboard', ['month' => '2026-01']))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('overview.month_label', 'January 2026')->where('overview.attendance.entries', 1)->has('overview.payroll.recent', 1)
        ->where('overview.payroll.series.0.months.0.month', '2025-08')->where('overview.payroll.series.0.months.5.month', '2026-01')
        ->where('overview.payroll.series.0.months.5.net_minor', 10000));
});

test('invalid reporting months return validation errors', function (mixed $month) {
    seedAccessControl();
    $this->actingAs(userWithRole(SystemRole::Employee->value))->get(route('dashboard', ['month' => $month]))->assertSessionHasErrors('month');
})->with(['unknown' => ['invalid'], 'invalid month' => ['2026-13'], 'unsupported year' => ['0000-01'], 'extra characters' => ['2026-06-01'], 'array input' => [['2026-06']]]);

test('approval queues count only current assigned steps in authorized departments', function () {
    seedAccessControl();
    $this->freezeTime();
    $actor = userWithRole(SystemRole::SystemAdministrator->value);
    $creator = userWithRole(SystemRole::Employee->value);
    $otherApprover = userWithRole(SystemRole::SystemAdministrator->value);
    $allowed = Department::factory()->create();
    $other = Department::factory()->create();
    $scope = AccessScopeAssignment::factory()->create(['user_id' => $actor->id, 'scope_type' => AccessScopeType::SpecificDepartments]);
    $scope->departments()->attach($allowed);
    publishedApprovalWorkflow([['approvers' => [['user_id' => $actor->id], ['user_id' => $otherApprover->id]]]]);
    $engine = app(ApprovalEngine::class);
    $visible = $engine->submit($creator, ['request_type' => 'leave', 'title' => 'Allowed request', 'department_id' => $allowed->id]);
    $visible->currentStep()->update(['due_at' => now()->subHour()]);
    $engine->submit($creator, ['request_type' => 'leave', 'title' => 'Hidden request', 'department_id' => $other->id]);
    $this->actingAs($actor)->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('overview.approvals.pending', 1)->where('overview.approvals.overdue', 1)
        ->where('overview.approvals.items.0.id', $visible->id)->missing('overview.approvals.items.0.amount'));
});

test('expired delegations and completed votes are omitted from the approval queue', function () {
    seedAccessControl();
    $this->freezeTime();
    $actor = userWithRole(SystemRole::SystemAdministrator->value);
    $creator = userWithRole(SystemRole::Employee->value);
    $approver = userWithRole(SystemRole::SystemAdministrator->value);
    publishedApprovalWorkflow([['completion_rule' => 'all', 'approvers' => [['user_id' => $approver->id]]]]);
    $engine = app(ApprovalEngine::class);
    $request = $engine->submit($creator, ['request_type' => 'leave', 'title' => 'Delegated request']);
    $delegation = ApprovalDelegation::factory()->expired()->create(['delegator_id' => $approver->id, 'delegate_id' => $actor->id]);
    $this->actingAs($actor)->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page->where('overview.approvals.pending', 0));
    $delegation->update(['starts_at' => now()->subHour(), 'ends_at' => now()->addDay()]);
    $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page->where('overview.approvals.pending', 1));
    $engine->approve($actor, $request);
    $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page->where('overview.approvals.pending', 0));
});

test('own team dashboard access includes managed departments without granting descendants', function () {
    seedAccessControl();
    $this->freezeTime();
    $actor = userWithRole(SystemRole::TeamLeader->value);
    $team = Department::factory()->create();
    $child = Department::factory()->create(['parent_id' => $team->id]);
    DepartmentManager::factory()->create(['department_id' => $team->id, 'user_id' => $actor->id]);
    DepartmentAssignment::factory()->create(['department_id' => $team->id]);
    DepartmentAssignment::factory()->create(['department_id' => $child->id]);
    AttendanceEntry::factory()->create(['department_id' => $team->id]);
    AttendanceEntry::factory()->count(2)->create(['department_id' => $child->id]);
    $this->actingAs($actor)->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('overview.workforce.active_employees', 1)->where('overview.attendance.entries', 1)->where('overview.payroll', null));
});

test('a payroll officer with no assigned departments never receives company wide totals', function () {
    seedAccessControl();
    $actor = userWithRole(SystemRole::PayrollOfficer->value);
    PayrollRun::factory()->create(['status' => 'released', 'net_minor' => 999999]);
    $this->actingAs($actor)->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('overview.payroll.open', 0)->where('overview.payroll.released', 0)->has('overview.payroll.series', 0)
        ->has('overview.payroll.recent', 0));
});

test('a decision already recorded by the user is excluded while other parallel approvals remain pending', function () {
    seedAccessControl();
    $actor = userWithRole(SystemRole::SystemAdministrator->value);
    $other = userWithRole(SystemRole::SystemAdministrator->value);
    $creator = userWithRole(SystemRole::Employee->value);
    publishedApprovalWorkflow([['completion_rule' => 'all', 'approvers' => [['user_id' => $actor->id], ['user_id' => $other->id]]]]);
    $engine = app(ApprovalEngine::class);
    $request = $engine->submit($creator, ['request_type' => 'leave', 'title' => 'Parallel review']);
    $this->actingAs($actor)->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page->where('overview.approvals.pending', 1));
    $engine->approve($actor, $request);
    expect($request->refresh()->status->value)->toBe('pending');
    $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page->where('overview.approvals.pending', 0));
});

test('assignment does not expose a queue item when the user lacks its required permission', function () {
    seedAccessControl();
    $actor = userWithRole(SystemRole::DepartmentManager->value);
    $creator = userWithRole(SystemRole::Employee->value);
    publishedApprovalWorkflow([['required_permission' => 'payroll.release', 'approvers' => [['user_id' => $actor->id]]]]);
    app(ApprovalEngine::class)->submit($creator, ['request_type' => 'leave', 'title' => 'Restricted step']);
    $this->actingAs($actor)->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page->where('overview.approvals.pending', 0));
});
