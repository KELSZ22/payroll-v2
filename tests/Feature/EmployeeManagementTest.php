<?php

use App\Features\AccessControl\Models\AccessScopeAssignment;
use App\Features\Departments\Models\Department;
use App\Features\Departments\Models\DepartmentAssignment;
use App\Features\Departments\Models\DepartmentManager;
use App\Features\Employees\Models\Employee;
use App\Features\Employees\Models\EmploymentHistory;
use App\Shared\Enums\AccessScopeType;
use App\Shared\Enums\SystemRole;
use Inertia\Testing\AssertableInertia as Assert;

function employeeProfileData(Department $department, array $overrides = []): array
{
    return array_replace([
        'employee_number' => 'EMP-NEW',
        'first_name' => 'Taylor',
        'last_name' => 'Rivera',
        'email' => 'taylor@example.test',
        'phone' => '09123456789',
        'job_title' => 'Engineer',
        'employment_type' => 'regular',
        'status' => 'active',
        'hired_on' => '2026-01-01',
        'department_id' => $department->id,
        'reason' => 'New hire',
    ], $overrides);
}

test('guests must sign in to access employees', function () {
    $this->get(route('employees.index'))->assertRedirect(route('login'));
});

test('administrators can create a profile with a primary department and employment history', function () {
    seedAccessControl();
    $this->freezeTime();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $department = Department::factory()->create();
    $this->actingAs($admin)->post(route('employees.store'), employeeProfileData($department, ['user_id' => $admin->id, 'archived_at' => now()]))->assertRedirect();
    $employee = Employee::query()->where('employee_number', 'EMP-NEW')->firstOrFail();
    expect($employee->user_id)->toBeNull();
    expect($employee->archived_at)->toBeNull();
    $this->assertDatabaseHas('department_assignments', ['employee_id' => $employee->id, 'department_id' => $department->id, 'assignment_type' => 'primary']);
    $this->assertDatabaseHas('employment_histories', ['employee_id' => $employee->id, 'event' => 'created', 'actor_id' => $admin->id]);
    $this->assertDatabaseHas('audit_logs', ['auditable_id' => $employee->id, 'action' => 'employee.created']);
    $this->actingAs($admin)->get(route('employees.show', $employee))->assertOk()->assertInertia(fn (Assert $page) => $page->component('employees/show')->where('employee.job_title', 'Engineer')->has('history', 1));
});

test('profile changes retain previous employment snapshots', function () {
    seedAccessControl();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $department = Department::factory()->create();
    $this->actingAs($admin)->post(route('employees.store'), employeeProfileData($department))->assertRedirect();
    $employee = Employee::query()->where('employee_number', 'EMP-NEW')->firstOrFail();
    $this->put(route('employees.update', $employee), employeeProfileData($department, ['job_title' => 'Senior engineer', 'reason' => 'Promotion']))->assertRedirect(route('employees.show', $employee));
    expect($employee->refresh()->job_title)->toBe('Senior engineer');
    expect($employee->employmentHistory()->oldest('id')->first()->profile['job_title'])->toBe('Engineer');
    expect($employee->employmentHistory()->latest('id')->first()->profile['reason'])->toBe('Promotion');
    $this->assertDatabaseHas('audit_logs', ['action' => 'employee.updated', 'auditable_id' => $employee->id]);
});

test('archive and restore preserve employment and department history', function () {
    seedAccessControl();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $employee = Employee::factory()->create();
    $assignment = DepartmentAssignment::factory()->for($employee)->create();
    $this->actingAs($admin)->post(route('employees.archive', $employee))->assertRedirect();
    expect($employee->refresh()->status->value)->toBe('archived');
    $this->put(route('employees.update', $employee), [])->assertForbidden();
    $this->delete(route('employees.restore', $employee))->assertRedirect();
    expect($employee->refresh()->status->value)->toBe('inactive');
    expect($employee->archived_at)->toBeNull();
    $this->assertDatabaseHas('department_assignments', ['id' => $assignment->id]);
    expect($employee->employmentHistory()->orderBy('id')->pluck('event')->all())->toBe(['archived', 'restored']);
});

test('auditors can read employees but cannot mutate their records', function () {
    seedAccessControl();
    $auditor = userWithRole(SystemRole::Auditor->value);
    $employee = Employee::factory()->create();
    $this->actingAs($auditor)->get(route('employees.index'))->assertOk();
    $this->get(route('employees.show', $employee))->assertOk();
    $this->post(route('employees.store'), [])->assertForbidden();
    $this->put(route('employees.update', $employee), [])->assertForbidden();
    $this->post(route('employees.archive', $employee))->assertForbidden();
    $this->post(route('employees.assignments.store', $employee), [])->assertForbidden();
    $this->post(route('employees.transfers.store', $employee), [])->assertForbidden();
});

test('department scopes constrain lists direct access and employee creation', function () {
    seedAccessControl();
    $actor = userWithRole(SystemRole::HrManager->value);
    $allowed = Department::factory()->create();
    $other = Department::factory()->create();
    $scope = AccessScopeAssignment::factory()->create(['user_id' => $actor->id, 'scope_type' => AccessScopeType::SpecificDepartments]);
    $scope->departments()->attach($allowed);
    $visible = Employee::factory()->create();
    $hidden = Employee::factory()->create();
    DepartmentAssignment::factory()->for($visible)->create(['department_id' => $allowed->id]);
    DepartmentAssignment::factory()->for($hidden)->create(['department_id' => $other->id]);
    $this->actingAs($actor)->get(route('employees.index'))->assertInertia(fn (Assert $page) => $page->has('employees.data', 1)->where('employees.data.0.id', $visible->id));
    $this->get(route('employees.index', ['department_id' => $other->id]))->assertForbidden();
    $this->get(route('employees.show', $hidden))->assertForbidden();
    $this->put(route('employees.update', $hidden), [])->assertForbidden();
    $this->post(route('employees.store'), employeeProfileData($other))->assertForbidden();
    $this->assertDatabaseMissing('employees', ['employee_number' => 'EMP-NEW']);
    $this->post(route('employees.assignments.store', $visible), ['department_id' => $other->id, 'assignment_type' => 'secondary', 'starts_on' => today()->toDateString()])->assertForbidden();
    $this->post(route('employees.transfers.store', $visible), ['from_department_id' => $allowed->id, 'to_department_id' => $other->id, 'effective_on' => today()->toDateString(), 'reason' => 'Move'])->assertSessionHasErrors('to_department_id');
    $this->assertDatabaseCount('department_transfers', 0);
});

test('own record access requires permission and does not grant profile editing', function () {
    seedAccessControl();
    $actor = userWithRole(SystemRole::Employee->value);
    $actor->givePermissionTo('employees.view', 'employees.update');
    $own = Employee::factory()->create(['user_id' => $actor->id]);
    $other = Employee::factory()->create();
    $this->actingAs($actor)->get(route('employees.show', $own))->assertOk();
    $this->get(route('employees.show', $other))->assertForbidden();
    $this->put(route('employees.update', $own), [])->assertForbidden();
});

test('scoped editors cannot change a profile shared with an unauthorized department', function () {
    seedAccessControl();
    $actor = userWithRole(SystemRole::HrManager->value);
    $allowed = Department::factory()->create();
    $other = Department::factory()->create();
    $scope = AccessScopeAssignment::factory()->create(['user_id' => $actor->id, 'scope_type' => AccessScopeType::SpecificDepartments]);
    $scope->departments()->attach($allowed);
    $employee = Employee::factory()->create();
    DepartmentAssignment::factory()->for($employee)->create(['department_id' => $allowed->id]);
    DepartmentAssignment::factory()->for($employee)->create(['department_id' => $other->id, 'assignment_type' => 'secondary']);
    $this->actingAs($actor)->get(route('employees.show', $employee))->assertInertia(fn (Assert $page) => $page->has('assignments', 1)->where('can.update', false));
    $this->put(route('employees.update', $employee), [])->assertForbidden();
});

test('future transfers change active membership on the effective date without overlap', function () {
    seedAccessControl();
    $this->freezeTime();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $employee = Employee::factory()->create();
    $source = Department::factory()->create();
    $destination = Department::factory()->create();
    DepartmentAssignment::factory()->for($employee)->create(['department_id' => $source->id, 'assignment_type' => 'primary']);
    $effective = today()->addWeek()->toDateString();
    $this->actingAs($admin)->post(route('employees.transfers.store', $employee), ['from_department_id' => $source->id, 'to_department_id' => $destination->id, 'effective_on' => $effective, 'reason' => 'Team move'])->assertRedirect();
    expect($employee->assignments()->active()->pluck('department_id')->all())->toBe([$source->id]);
    $this->travelTo($effective);
    expect($employee->assignments()->active()->pluck('department_id')->all())->toBe([$destination->id]);
    $this->assertDatabaseHas('department_transfers', ['employee_id' => $employee->id, 'reason' => 'Team move']);
    expect($employee->transfers()->first()->effective_on->toDateString())->toBe($effective);
    $this->assertDatabaseHas('audit_logs', ['action' => 'department.member_transferred', 'auditable_id' => $employee->id]);
    $this->post(route('employees.transfers.store', $employee), ['from_department_id' => $source->id, 'to_department_id' => $destination->id, 'effective_on' => $effective, 'reason' => 'Duplicate'])->assertSessionHasErrors('employee_id');
    $this->assertDatabaseCount('department_transfers', 1);
});

test('future assignments cannot overlap primary assignments', function () {
    seedAccessControl();
    $this->freezeTime();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $employee = Employee::factory()->create();
    $department = Department::factory()->create();
    DepartmentAssignment::factory()->for($employee)->create(['assignment_type' => 'primary', 'starts_on' => today()->addMonth()->toDateString()]);
    $this->actingAs($admin)->post(route('employees.assignments.store', $employee), ['department_id' => $department->id, 'assignment_type' => 'primary', 'starts_on' => today()->toDateString()])->assertSessionHasErrors('assignment_type');
    $this->assertDatabaseCount('department_assignments', 1);
    $this->post(route('employees.assignments.store', $employee), ['department_id' => $department->id, 'assignment_type' => 'secondary', 'starts_on' => today()->toDateString()])->assertRedirect();
    $this->assertDatabaseHas('department_assignments', ['employee_id' => $employee->id, 'department_id' => $department->id, 'assignment_type' => 'secondary']);
});

test('invalid profile data creates no employee or history', function (array $changes, string $field) {
    seedAccessControl();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $department = Department::factory()->create();
    $this->actingAs($admin)->post(route('employees.store'), employeeProfileData($department, $changes))->assertSessionHasErrors($field);
    $this->assertDatabaseMissing('employees', ['employee_number' => 'EMP-NEW']);
    $this->assertDatabaseCount('employment_histories', 0);
})->with([
    'missing first name' => [['first_name' => ''], 'first_name'],
    'invalid email' => [['email' => 'invalid'], 'email'],
    'unknown employment type' => [['employment_type' => 'unknown'], 'employment_type'],
    'archive through profile' => [['status' => 'archived'], 'status'],
    'employment ending before hire' => [['status' => 'inactive', 'ended_on' => '2025-01-01'], 'ended_on'],
    'active ended employment' => [['ended_on' => '2026-02-01'], 'ended_on'],
    'missing reason' => [['reason' => ''], 'reason'],
]);

test('directory filters apply before pagination', function () {
    seedAccessControl();
    $actor = userWithRole(SystemRole::SystemAdministrator->value);
    $wanted = Employee::factory()->create(['last_name' => 'UniqueMatch']);
    Employee::factory()->archived()->create(['last_name' => 'UniqueMatch']);
    Employee::factory()->count(21)->create();
    $this->actingAs($actor)->get(route('employees.index', ['search' => 'UniqueMatch', 'status' => 'active']))->assertInertia(fn (Assert $page) => $page->where('employees.total', 1)->where('employees.data.0.id', $wanted->id));
});

test('employment history cannot be overwritten or deleted through models', function () {
    $history = EmploymentHistory::factory()->create();
    expect(fn () => $history->update(['event' => 'rewritten']))->toThrow(RuntimeException::class);
    expect(fn () => $history->delete())->toThrow(RuntimeException::class);
    $this->assertDatabaseHas('employment_histories', ['id' => $history->id, 'event' => 'created']);
});

test('own team scopes include managed departments without granting descendant access', function () {
    seedAccessControl();
    $this->freezeTime();
    $actor = userWithRole(SystemRole::TeamLeader->value);
    $team = Department::factory()->create();
    $child = Department::factory()->create(['parent_id' => $team->id]);
    DepartmentManager::factory()->create(['user_id' => $actor->id, 'department_id' => $team->id]);
    $member = Employee::factory()->create();
    $other = Employee::factory()->create();
    DepartmentAssignment::factory()->for($member)->create(['department_id' => $team->id]);
    DepartmentAssignment::factory()->for($other)->create(['department_id' => $child->id]);
    $this->actingAs($actor)->get(route('employees.index'))->assertInertia(fn (Assert $page) => $page->has('employees.data', 1)->where('employees.data.0.id', $member->id));
    $this->get(route('employees.show', $other))->assertForbidden();
    $actor->givePermissionTo('employees.transfer');
    $destination = Department::factory()->create();
    DepartmentManager::factory()->create(['user_id' => $actor->id, 'department_id' => $destination->id]);
    $this->post(route('employees.transfers.store', $member), [
        'from_department_id' => $team->id,
        'to_department_id' => $destination->id,
        'effective_on' => today()->toDateString(),
        'reason' => 'Move within managed teams',
    ])->assertRedirect();
    $this->assertDatabaseHas('department_transfers', ['employee_id' => $member->id, 'to_department_id' => $destination->id]);
});

test('employee forms are available only with the corresponding permissions', function () {
    seedAccessControl();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $auditor = userWithRole(SystemRole::Auditor->value);
    $employee = Employee::factory()->create();
    $this->actingAs($admin)->get(route('employees.create'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('employees/create'));
    $this->get(route('employees.edit', $employee))->assertOk()->assertInertia(fn (Assert $page) => $page->component('employees/edit')->where('employee.id', $employee->id));
    $this->actingAs($auditor)->get(route('employees.create'))->assertForbidden();
    $this->get(route('employees.edit', $employee))->assertForbidden();
});

test('duplicate employee identifiers and email addresses are rejected', function () {
    seedAccessControl();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $department = Department::factory()->create();
    $existing = Employee::factory()->create();
    $this->actingAs($admin)->post(route('employees.store'), employeeProfileData($department, ['employee_number' => $existing->employee_number, 'email' => $existing->email]))->assertSessionHasErrors(['employee_number', 'email']);
    $this->assertDatabaseCount('employees', 1);
    $this->assertDatabaseCount('employment_histories', 0);
});

test('inactive departments cannot receive new employees', function () {
    seedAccessControl();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $department = Department::factory()->create(['status' => 'inactive']);
    $this->actingAs($admin)->post(route('employees.store'), employeeProfileData($department))->assertSessionHasErrors('department_id');
    $this->assertDatabaseCount('employees', 0);
    $this->assertDatabaseCount('employment_histories', 0);
});

test('inactive employee profiles can be recorded without allowing transfers', function () {
    seedAccessControl();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $department = Department::factory()->create();
    $this->actingAs($admin)->post(route('employees.store'), employeeProfileData($department, ['status' => 'inactive', 'ended_on' => '2026-02-01']))->assertRedirect();
    $employee = Employee::query()->firstOrFail();
    expect($employee->status->value)->toBe('inactive');
    $this->post(route('employees.transfers.store', $employee), [])->assertForbidden();
    $this->post(route('employees.assignments.store', $employee), [])->assertForbidden();
});

test('transfers reject past dates and conflicting destination assignments', function () {
    seedAccessControl();
    $this->freezeTime();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $employee = Employee::factory()->create();
    $source = Department::factory()->create();
    $destination = Department::factory()->create();
    DepartmentAssignment::factory()->for($employee)->create(['department_id' => $source->id, 'assignment_type' => 'primary']);
    DepartmentAssignment::factory()->for($employee)->create(['department_id' => $destination->id, 'assignment_type' => 'secondary', 'starts_on' => today()->addMonth()->toDateString()]);
    $payload = ['from_department_id' => $source->id, 'to_department_id' => $destination->id, 'effective_on' => today()->subDay()->toDateString(), 'reason' => 'Transfer'];
    $this->actingAs($admin)->post(route('employees.transfers.store', $employee), $payload)->assertSessionHasErrors('effective_on');
    $this->post(route('employees.transfers.store', $employee), [...$payload, 'effective_on' => today()->toDateString()])->assertSessionHasErrors('employee_id');
    $this->assertDatabaseCount('department_transfers', 0);
    expect($employee->assignments()->where('department_id', $source->id)->first()->ends_on)->toBeNull();
});

test('department membership endpoints cannot attach employees outside their scope', function () {
    seedAccessControl();
    $actor = userWithRole(SystemRole::HrManager->value);
    $allowed = Department::factory()->create();
    $other = Department::factory()->create();
    $scope = AccessScopeAssignment::factory()->create(['user_id' => $actor->id, 'scope_type' => AccessScopeType::SpecificDepartments]);
    $scope->departments()->attach($allowed);
    $employee = Employee::factory()->create();
    DepartmentAssignment::factory()->for($employee)->create(['department_id' => $other->id]);
    $this->actingAs($actor)->post(route('departments.members.store', $allowed), ['employee_id' => $employee->id, 'assignment_type' => 'secondary', 'starts_on' => today()->toDateString()])->assertForbidden();
    $this->assertDatabaseCount('department_assignments', 1);
});
