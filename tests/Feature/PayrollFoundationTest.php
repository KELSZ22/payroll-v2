<?php

use App\Features\AccessControl\Models\AccessScopeAssignment;
use App\Features\Approvals\Models\ApprovalDelegation;
use App\Features\Approvals\Services\ApprovalEngine;
use App\Features\Attendance\Models\AttendanceEntry;
use App\Features\Compensation\Models\CompensationRate;
use App\Features\Departments\Models\Department;
use App\Features\Departments\Models\DepartmentAssignment;
use App\Features\Employees\Models\Employee;
use App\Features\Payroll\Models\PayrollAdjustment;
use App\Features\Payroll\Models\PayrollEntry;
use App\Features\Payroll\Models\PayrollRun;
use App\Models\User;
use App\Shared\Enums\AccessScopeType;
use App\Shared\Enums\ApprovalRequestType;
use App\Shared\Enums\SystemRole;
use Inertia\Testing\AssertableInertia as Assert;

/** @return array{run: PayrollRun, attendance: AttendanceEntry, rate: CompensationRate, employee: Employee} */
function payrollInputs(User $preparer): array
{
    $employee = Employee::factory()->create();
    $department = Department::factory()->create();
    DepartmentAssignment::factory()->for($employee)->create(['department_id' => $department->id]);
    $attendance = AttendanceEntry::factory()->for($employee)->approved()->create(['department_id' => $department->id, 'overtime_minutes' => 60]);
    $rate = CompensationRate::factory()->for($employee)->approved()->create();
    $run = PayrollRun::factory()->create(['department_id' => $department->id, 'prepared_by' => $preparer->id]);

    return compact('run', 'attendance', 'rate', 'employee');
}

test('payroll calculates submits approves finalizes and releases an immutable payslip', function () {
    seedAccessControl();
    $this->freezeTime();
    $preparer = userWithRole(SystemRole::SystemAdministrator->value);
    $approver = userWithRole(SystemRole::PayrollManager->value);
    $approver->givePermissionTo('payroll.release');
    $releaser = userWithRole(SystemRole::FinanceDirector->value);
    $owner = userWithRole(SystemRole::Employee->value);
    ['run' => $run, 'employee' => $employee] = payrollInputs($preparer);
    $employee->update(['user_id' => $owner->id]);
    publishedApprovalWorkflow([['required_permission' => 'payroll.approve', 'approvers' => [['user_id' => $preparer->id], ['user_id' => $approver->id]]]], ['request_type' => ApprovalRequestType::PayrollRun]);
    $this->actingAs($preparer)->post(route('payroll.adjustment', $run), ['employee_id' => $employee->id, 'kind' => 'deduction', 'code' => 'DEDUCTION', 'description' => 'Authorized deduction', 'amount' => '10.25'])->assertRedirect()->assertSessionHasNoErrors();
    $this->post(route('payroll.adjustment', $run), ['employee_id' => $employee->id, 'kind' => 'earning', 'code' => 'ALLOWANCE', 'description' => 'Allowance', 'amount' => '25.00'])->assertRedirect()->assertSessionHasNoErrors();
    $this->post(route('payroll.calculate', $run))->assertRedirect()->assertSessionHasNoErrors();
    expect($run->refresh()->status)->toBe('calculated');
    expect($run->gross_minor)->toBe(95000);
    expect($run->deductions_minor)->toBe(1025);
    expect($run->net_minor)->toBe(93975);
    $entry = $run->entries()->firstOrFail();
    expect($entry->snapshot['version'])->toBe('hourly-v1');
    $this->post(route('payroll.submit', $run), ['policies_reviewed' => true])->assertRedirect()->assertSessionHasNoErrors();
    $approval = $run->refresh()->approvalRequest;
    $this->post(route('approvals.approve', $approval))->assertForbidden();
    $this->actingAs($approver)->post(route('approvals.approve', $approval))->assertRedirect()->assertSessionHasNoErrors();
    $this->actingAs($owner)->get(route('payslips.show', $entry))->assertForbidden();
    $this->actingAs($releaser)->post(route('payroll.finalize', $run))->assertRedirect()->assertSessionHasNoErrors();
    $this->actingAs($preparer)->post(route('payroll.release', $run))->assertSessionHasErrors('payroll');
    $this->actingAs($approver)->post(route('payroll.release', $run))->assertSessionHasErrors('payroll');
    $this->actingAs($releaser)->post(route('payroll.release', $run))->assertRedirect()->assertSessionHasNoErrors();
    expect($run->refresh()->status)->toBe('released');
    $this->actingAs($owner)->get(route('payslips.show', $entry))->assertOk()->assertInertia(fn (Assert $page) => $page->component('payroll/payslip')->where('entry.net_minor', 93975));
    $this->get(route('payslips.index'))->assertInertia(fn (Assert $page) => $page->has('payslips.data', 1));
    $outsider = userWithRole(SystemRole::Employee->value);
    $this->actingAs($outsider)->get(route('payslips.show', $entry))->assertForbidden();
    $this->assertDatabaseHas('audit_logs', ['action' => 'payroll.released', 'auditable_id' => $run->id]);
    expect(fn () => $entry->update(['net_minor' => 1]))->toThrow(RuntimeException::class);
});

test('payroll creation validates inputs and ignores client supplied totals', function () {
    seedAccessControl();
    $this->freezeTime();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $department = Department::factory()->create();
    $this->actingAs($admin)->post(route('payroll.store'), ['name' => 'December payroll', 'department_id' => $department->id,
        'period_start' => today()->startOfMonth()->toDateString(), 'period_end' => today()->toDateString(), 'currency' => 'USD', 'status' => 'released', 'net_minor' => 999])->assertRedirect()->assertSessionHasNoErrors();
    $run = PayrollRun::query()->firstOrFail();
    expect($run->status)->toBe('draft');
    expect($run->net_minor)->toBe(0);
    $this->assertDatabaseHas('audit_logs', ['action' => 'payroll.created', 'auditable_id' => $run->id]);
});

test('repeat calculation is idempotent and attendance cannot be paid by two runs', function () {
    seedAccessControl();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    ['run' => $run] = payrollInputs($admin);
    $this->actingAs($admin)->post(route('payroll.calculate', $run))->assertRedirect()->assertSessionHasNoErrors();
    $this->post(route('payroll.calculate', $run))->assertRedirect()->assertSessionHasNoErrors();
    $this->assertDatabaseCount('payroll_entries', 1);
    $this->assertDatabaseCount('payroll_entry_attendance', 1);
    $other = PayrollRun::factory()->create(['department_id' => $run->department_id, 'prepared_by' => $admin->id]);
    $this->post(route('payroll.calculate', $other))->assertSessionHasErrors('payroll');
    expect($other->refresh()->status)->toBe('draft');
    $this->assertDatabaseCount('payroll_entries', 1);
});

test('payroll blocks missing or mismatched approved rates and unapproved attendance', function (string $problem) {
    seedAccessControl();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    ['run' => $run, 'rate' => $rate, 'attendance' => $attendance] = payrollInputs($admin);
    if ($problem === 'pending attendance') {
        $attendance->update(['status' => 'pending']);
    } else {
        CompensationRate::query()->whereKey($rate->id)->update(match ($problem) {
            'unapproved rate' => ['status' => 'pending'],
            'future rate' => ['effective_on' => today()->addYear()->toDateString()],
            'wrong currency' => ['currency' => 'EUR'],
        });
    }
    $this->actingAs($admin)->post(route('payroll.calculate', $run))->assertSessionHasErrors('payroll');
    $this->assertDatabaseCount('payroll_entries', 0);
    $this->assertDatabaseCount('payroll_entry_attendance', 0);
})->with(['pending attendance', 'unapproved rate', 'future rate', 'wrong currency']);

test('work dates select the approved rate effective on that date and keep snapshots stable', function () {
    seedAccessControl();
    $this->freezeTime();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    ['run' => $run, 'employee' => $employee] = payrollInputs($admin);
    $yesterday = today()->subDay()->toDateString();
    $run->update(['period_start' => $yesterday]);
    AttendanceEntry::factory()->for($employee)->approved()->create(['department_id' => $run->department_id, 'work_date' => $yesterday, 'overtime_minutes' => 0]);
    CompensationRate::factory()->for($employee)->approved()->create(['effective_on' => today()->toDateString(), 'hourly_rate_minor' => 20000]);
    $this->actingAs($admin)->post(route('payroll.calculate', $run))->assertRedirect()->assertSessionHasNoErrors();
    expect($run->refresh()->gross_minor)->toBe(265000);
    $entry = $run->entries()->firstOrFail();
    $oldSnapshot = $entry->snapshot;
    $employee->update(['first_name' => 'Changed']);
    CompensationRate::factory()->for($employee)->approved()->create(['effective_on' => today()->addDay()->toDateString(), 'hourly_rate_minor' => 30000]);
    expect($entry->refresh()->snapshot)->toBe($oldSnapshot);
});

test('calculation rolls back every entry if a later employee is missing a rate', function () {
    seedAccessControl();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    ['run' => $run] = payrollInputs($admin);
    AttendanceEntry::factory()->approved()->create(['department_id' => $run->department_id]);
    $this->actingAs($admin)->post(route('payroll.calculate', $run))->assertSessionHasErrors('payroll');
    $this->assertDatabaseCount('payroll_entries', 0);
    $this->assertDatabaseCount('payroll_entry_attendance', 0);
    expect($run->refresh()->status)->toBe('draft');
});

test('deductions above gross pay are rejected without reserving attendance', function () {
    seedAccessControl();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    ['run' => $run, 'employee' => $employee] = payrollInputs($admin);
    PayrollAdjustment::factory()->create(['payroll_run_id' => $run->id, 'employee_id' => $employee->id, 'amount_minor' => 99999999]);
    $this->actingAs($admin)->post(route('payroll.calculate', $run))->assertSessionHasErrors('payroll');
    $this->assertDatabaseCount('payroll_entries', 0);
    $this->assertDatabaseCount('payroll_entry_attendance', 0);
});

test('calculated attendance and payroll adjustments cannot be edited', function () {
    seedAccessControl();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    ['run' => $run, 'employee' => $employee, 'attendance' => $attendance] = payrollInputs($admin);
    $this->actingAs($admin)->post(route('payroll.calculate', $run))->assertRedirect()->assertSessionHasNoErrors();
    $this->put(route('attendance.update', $attendance), ['employee_id' => $employee->id, 'department_id' => $run->department_id, 'work_date' => $attendance->work_date->toDateString(), 'regular_minutes' => 1, 'overtime_minutes' => 0])->assertSessionHasErrors('attendance');
    $this->post(route('payroll.adjustment', $run), ['employee_id' => $employee->id, 'kind' => 'earning', 'code' => 'LATE', 'description' => 'Late change', 'amount' => '100.00'])->assertSessionHasErrors('payroll');
    expect($attendance->refresh()->regular_minutes)->toBe(480);
    $this->get(route('attendance.index'))->assertInertia(fn (Assert $page) => $page->where('entries.data.0.can_update', false)->where('entries.data.0.is_locked', true));
});

test('cancelling preserves snapshots and frees attendance for a corrected run', function () {
    seedAccessControl();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    ['run' => $run] = payrollInputs($admin);
    $this->actingAs($admin)->post(route('payroll.calculate', $run))->assertRedirect()->assertSessionHasNoErrors();
    $this->post(route('payroll.cancel', $run))->assertRedirect()->assertSessionHasNoErrors();
    expect($run->refresh()->status)->toBe('cancelled');
    $this->assertDatabaseCount('payroll_entries', 1);
    $this->assertDatabaseCount('payroll_entry_attendance', 0);
    $corrected = PayrollRun::factory()->create(['department_id' => $run->department_id, 'prepared_by' => $admin->id]);
    $this->post(route('payroll.calculate', $corrected))->assertRedirect()->assertSessionHasNoErrors();
    expect($corrected->refresh()->net_minor)->toBe(92500);
    $this->assertDatabaseCount('payroll_entries', 2);
});

test('payroll cannot finalize or release without completed approval', function () {
    seedAccessControl();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    ['run' => $run] = payrollInputs($admin);
    $this->actingAs($admin)->post(route('payroll.finalize', $run))->assertSessionHasErrors('payroll');
    $this->post(route('payroll.release', $run))->assertSessionHasErrors('payroll');
    $this->post(route('payroll.submit', $run), ['policies_reviewed' => true])->assertSessionHasErrors('payroll');
    $this->post(route('payroll.calculate', $run))->assertRedirect()->assertSessionHasNoErrors();
    $this->post(route('payroll.submit', $run), [])->assertSessionHasErrors('policies_reviewed');
    $this->post(route('payroll.submit', $run), ['policies_reviewed' => true])->assertSessionHasErrors('request_type');
    expect($run->refresh()->status)->toBe('calculated');
});

test('rejected payroll can be resubmitted without changing its frozen results', function () {
    seedAccessControl();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $approver = userWithRole(SystemRole::PayrollManager->value);
    ['run' => $run] = payrollInputs($admin);
    publishedApprovalWorkflow([['approvers' => [['user_id' => $approver->id]]]], ['request_type' => ApprovalRequestType::PayrollRun]);
    $this->actingAs($admin)->post(route('payroll.calculate', $run))->assertRedirect()->assertSessionHasNoErrors();
    $this->post(route('payroll.submit', $run), ['policies_reviewed' => true])->assertRedirect()->assertSessionHasNoErrors();
    $oldApproval = $run->refresh()->approvalRequest;
    app(ApprovalEngine::class)->reject($approver, $oldApproval, 'Review deductions');
    $this->post(route('payroll.submit', $run), ['policies_reviewed' => true])->assertRedirect()->assertSessionHasNoErrors();
    expect($run->refresh()->approval_request_id)->not->toBe($oldApproval->id);
    expect($run->approvalRequest->resubmitted_from_id)->toBe($oldApproval->id);
    $this->assertDatabaseCount('payroll_entries', 1);
    expect($run->net_minor)->toBe(92500);
});

test('department restrictions protect payroll lists slips and every transition', function () {
    seedAccessControl();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    ['run' => $run] = payrollInputs($admin);
    $scope = AccessScopeAssignment::factory()->create(['user_id' => $admin->id, 'scope_type' => AccessScopeType::SpecificDepartments]);
    $scope->departments()->attach(Department::factory()->create());
    $entry = PayrollEntry::factory()->create(['payroll_run_id' => $run->id]);
    $this->actingAs($admin)->get(route('payroll.index'))->assertInertia(fn (Assert $page) => $page->has('runs.data', 0));
    $this->get(route('payroll.show', $run))->assertForbidden();
    $this->get(route('payslips.show', $entry))->assertForbidden();
    foreach (['calculate', 'submit', 'finalize', 'release', 'cancel'] as $action) {
        $this->post(route('payroll.'.$action, $run), ['policies_reviewed' => true])->assertForbidden();
    }
});

test('auditors cannot mutate payroll and guests must sign in', function () {
    seedAccessControl();
    $this->get(route('payroll.index'))->assertRedirect(route('login'));
    $this->get(route('payslips.index'))->assertRedirect(route('login'));
    $actor = userWithRole(SystemRole::Auditor->value);
    $run = PayrollRun::factory()->create();
    $this->actingAs($actor)->get(route('payroll.show', $run))->assertOk();
    $this->post(route('payroll.store'), [])->assertForbidden();
    foreach (['calculate', 'submit', 'finalize', 'release', 'cancel'] as $action) {
        $this->post(route('payroll.'.$action, $run), ['policies_reviewed' => true])->assertForbidden();
    }
});

test('calculators and adjustment authors cannot approve even when workflow self approval protection is disabled', function () {
    seedAccessControl();
    $creator = userWithRole(SystemRole::SystemAdministrator->value);
    $calculator = userWithRole(SystemRole::SystemAdministrator->value);
    $author = userWithRole(SystemRole::SystemAdministrator->value);
    ['run' => $run, 'employee' => $employee] = payrollInputs($creator);
    publishedApprovalWorkflow([['approvers' => [['user_id' => $calculator->id], ['user_id' => $author->id]]]], ['request_type' => ApprovalRequestType::PayrollRun, 'prevent_self_approval' => false, 'require_separation_of_duties' => false]);
    $this->actingAs($author)->post(route('payroll.adjustment', $run), ['employee_id' => $employee->id, 'kind' => 'earning', 'code' => 'BONUS', 'description' => 'Bonus', 'amount' => '1.00'])->assertRedirect()->assertSessionHasNoErrors();
    $this->actingAs($calculator)->post(route('payroll.calculate', $run))->assertRedirect()->assertSessionHasNoErrors();
    $this->actingAs($creator)->post(route('payroll.submit', $run), ['policies_reviewed' => true])->assertRedirect()->assertSessionHasNoErrors();
    $approval = $run->refresh()->approvalRequest;
    $this->actingAs($calculator)->post(route('approvals.approve', $approval))->assertSessionHasErrors('request');
    $this->actingAs($author)->post(route('approvals.approve', $approval))->assertSessionHasErrors('request');
    expect($approval->refresh()->status->value)->toBe('pending');
});

test('approval assignment cannot bypass a payroll approvers current department scope', function () {
    seedAccessControl();
    $creator = userWithRole(SystemRole::SystemAdministrator->value);
    $approver = userWithRole(SystemRole::SystemAdministrator->value);
    ['run' => $run] = payrollInputs($creator);
    $scope = AccessScopeAssignment::factory()->create(['user_id' => $approver->id, 'scope_type' => AccessScopeType::SpecificDepartments]);
    $scope->departments()->attach(Department::factory()->create());
    publishedApprovalWorkflow([['approvers' => [['user_id' => $approver->id]]]], ['request_type' => ApprovalRequestType::PayrollRun]);
    $this->actingAs($creator)->post(route('payroll.calculate', $run))->assertRedirect()->assertSessionHasNoErrors();
    $this->post(route('payroll.submit', $run), ['policies_reviewed' => true])->assertRedirect()->assertSessionHasNoErrors();
    $approval = $run->refresh()->approvalRequest;
    $this->actingAs($approver)->post(route('approvals.approve', $approval))->assertSessionHasErrors('request');
    expect($approval->refresh()->status->value)->toBe('pending');
});

test('conditional workflows cannot bypass every payroll approval step', function () {
    seedAccessControl();
    $creator = userWithRole(SystemRole::SystemAdministrator->value);
    $approver = userWithRole(SystemRole::PayrollManager->value);
    ['run' => $run] = payrollInputs($creator);
    publishedApprovalWorkflow([['conditions' => [['field' => 'amount', 'operator' => 'gt', 'value' => 999999]], 'approvers' => [['user_id' => $approver->id]]]], ['request_type' => ApprovalRequestType::PayrollRun]);
    $this->actingAs($creator)->post(route('payroll.calculate', $run))->assertRedirect()->assertSessionHasNoErrors();
    $this->post(route('payroll.submit', $run), ['policies_reviewed' => true])->assertSessionHasErrors('payroll');
    expect($run->refresh()->status)->toBe('calculated');
    $this->assertDatabaseCount('approval_requests', 0);
});

test('preparers cannot use delegation to approve payroll they prepared', function () {
    seedAccessControl();
    $creator = userWithRole(SystemRole::SystemAdministrator->value);
    $delegate = userWithRole(SystemRole::SystemAdministrator->value);
    $this->freezeTime();
    ['run' => $run] = payrollInputs($creator);
    publishedApprovalWorkflow([['prevent_self_approval' => false, 'approvers' => [['user_id' => $creator->id]]]], ['request_type' => ApprovalRequestType::PayrollRun, 'prevent_self_approval' => false, 'require_separation_of_duties' => false]);
    $this->actingAs($creator)->post(route('payroll.calculate', $run))->assertRedirect()->assertSessionHasNoErrors();
    $this->post(route('payroll.submit', $run), ['policies_reviewed' => true])->assertRedirect()->assertSessionHasNoErrors();
    ApprovalDelegation::factory()->create(['delegator_id' => $creator->id, 'delegate_id' => $delegate->id]);
    $this->actingAs($delegate)->post(route('approvals.approve', $run->refresh()->approvalRequest))->assertSessionHasErrors('request');
    expect($run->approvalRequest->refresh()->status->value)->toBe('pending');
});

test('approval history across resubmissions still prevents an earlier approver releasing the same run', function () {
    seedAccessControl();
    $creator = userWithRole(SystemRole::SystemAdministrator->value);
    $firstApprover = userWithRole(SystemRole::SystemAdministrator->value);
    $reviewer = userWithRole(SystemRole::SystemAdministrator->value);
    $releaser = userWithRole(SystemRole::SystemAdministrator->value);
    ['run' => $run] = payrollInputs($creator);
    $workflow = publishedApprovalWorkflow([
        ['approvers' => [['user_id' => $firstApprover->id], ['user_id' => $releaser->id]]],
        ['approvers' => [['user_id' => $reviewer->id]]],
    ], ['request_type' => ApprovalRequestType::PayrollRun]);
    $this->actingAs($creator)->post(route('payroll.calculate', $run))->assertRedirect()->assertSessionHasNoErrors();
    $this->post(route('payroll.submit', $run), ['policies_reviewed' => true])->assertRedirect()->assertSessionHasNoErrors();
    $request = $run->refresh()->approvalRequest;
    app(ApprovalEngine::class)->approve($firstApprover, $request);
    app(ApprovalEngine::class)->reject($reviewer, $request->fresh(), 'Recheck');
    $this->post(route('payroll.submit', $run), ['policies_reviewed' => true])->assertRedirect()->assertSessionHasNoErrors();
    $newRequest = $run->refresh()->approvalRequest;
    app(ApprovalEngine::class)->approve($releaser, $newRequest);
    app(ApprovalEngine::class)->approve($reviewer, $newRequest->fresh());
    $this->actingAs($creator)->post(route('payroll.finalize', $run))->assertRedirect()->assertSessionHasNoErrors();
    $this->actingAs($firstApprover)->post(route('payroll.release', $run))->assertSessionHasErrors('payroll');
    expect($run->refresh()->status)->toBe('finalized');
});
