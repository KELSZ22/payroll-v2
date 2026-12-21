<?php

use App\Features\AccessControl\Models\AccessScopeAssignment;
use App\Features\Attendance\Models\AttendanceEntry;
use App\Features\Departments\Models\Department;
use App\Features\Departments\Models\DepartmentAssignment;
use App\Features\Employees\Models\Employee;
use App\Shared\Enums\AccessScopeType;
use App\Shared\Enums\SystemRole;
use Inertia\Testing\AssertableInertia as Assert;

test('employees can record their assigned attendance for independent approval', function () {
    seedAccessControl();
    $this->freezeTime();
    $actor = userWithRole(SystemRole::Employee->value);
    $employee = Employee::factory()->create(['user_id' => $actor->id]);
    $department = Department::factory()->create();
    DepartmentAssignment::factory()->for($employee)->create(['department_id' => $department->id]);
    $this->actingAs($actor)->post(route('attendance.store'), [
        'employee_id' => $employee->id, 'department_id' => $department->id, 'work_date' => today()->toDateString(),
        'regular_minutes' => 480, 'overtime_minutes' => 60, 'status' => 'approved', 'approved_by' => $actor->id,
    ])->assertRedirect(route('attendance.index'));
    $entry = AttendanceEntry::query()->firstOrFail();
    expect($entry->status)->toBe('pending');
    expect($entry->approved_by)->toBeNull();
    $approver = userWithRole(SystemRole::SystemAdministrator->value);
    $this->actingAs($approver)->post(route('attendance.approve', $entry))->assertRedirect()->assertSessionHasNoErrors();
    expect($entry->refresh()->status)->toBe('approved');
    $this->assertDatabaseHas('audit_logs', ['action' => 'attendance.approved', 'auditable_id' => $entry->id]);
});

test('attendance cannot be approved by its recorder or employee owner', function () {
    seedAccessControl();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $employee = Employee::factory()->create(['user_id' => $admin->id]);
    $recorded = AttendanceEntry::factory()->create(['recorded_by' => $admin->id]);
    $own = AttendanceEntry::factory()->for($employee)->create();
    $this->actingAs($admin)->post(route('attendance.approve', $recorded))->assertSessionHasErrors('attendance');
    $this->post(route('attendance.approve', $own))->assertSessionHasErrors('attendance');
    expect($recorded->refresh()->status)->toBe('pending');
    expect($own->refresh()->status)->toBe('pending');
});

test('attendance corrections reset approval and preserve an audit record', function () {
    seedAccessControl();
    $this->freezeTime();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $entry = AttendanceEntry::factory()->approved()->create();
    DepartmentAssignment::factory()->create(['employee_id' => $entry->employee_id, 'department_id' => $entry->department_id]);
    $this->actingAs($admin)->put(route('attendance.update', $entry), [
        'employee_id' => $entry->employee_id, 'department_id' => $entry->department_id, 'work_date' => today()->toDateString(),
        'regular_minutes' => 420, 'overtime_minutes' => 0,
    ])->assertRedirect()->assertSessionHasNoErrors();
    expect($entry->refresh()->status)->toBe('pending');
    expect($entry->regular_minutes)->toBe(420);
    expect($entry->approved_by)->toBeNull();
    $this->assertDatabaseHas('audit_logs', ['action' => 'attendance.saved', 'auditable_id' => $entry->id]);
});

test('attendance enforces department isolation and own employee records', function () {
    seedAccessControl();
    $actor = userWithRole(SystemRole::Employee->value);
    $own = Employee::factory()->create(['user_id' => $actor->id]);
    $visible = AttendanceEntry::factory()->for($own)->create();
    $hidden = AttendanceEntry::factory()->create();
    $this->actingAs($actor)->get(route('attendance.index'))->assertInertia(fn (Assert $page) => $page->has('entries.data', 1)->where('entries.data.0.id', $visible->id));
    $this->post(route('attendance.store'), ['employee_id' => $hidden->employee_id, 'department_id' => $hidden->department_id, 'work_date' => today()->toDateString(), 'regular_minutes' => 480, 'overtime_minutes' => 0])->assertForbidden();
    $manager = userWithRole(SystemRole::DepartmentManager->value);
    $scope = AccessScopeAssignment::factory()->create(['user_id' => $manager->id, 'scope_type' => AccessScopeType::SpecificDepartments]);
    $scope->departments()->attach($visible->department_id);
    $this->actingAs($manager)->post(route('attendance.approve', $hidden))->assertForbidden();
});

test('attendance rejects invalid daily totals and duplicate dates', function () {
    seedAccessControl();
    $this->freezeTime();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $employee = Employee::factory()->create();
    $department = Department::factory()->create();
    DepartmentAssignment::factory()->for($employee)->create(['department_id' => $department->id]);
    $payload = ['employee_id' => $employee->id, 'department_id' => $department->id, 'work_date' => today()->toDateString(), 'regular_minutes' => 1440, 'overtime_minutes' => 1];
    $this->actingAs($admin)->post(route('attendance.store'), $payload)->assertSessionHasErrors('regular_minutes');
    $this->post(route('attendance.store'), [...$payload, 'regular_minutes' => 480, 'overtime_minutes' => 0])->assertRedirect()->assertSessionHasNoErrors();
    $this->post(route('attendance.store'), [...$payload, 'regular_minutes' => 480, 'overtime_minutes' => 0])->assertSessionHasErrors('work_date');
    $this->assertDatabaseCount('attendance_entries', 1);
});

test('an employee must belong to the department on the work date', function () {
    seedAccessControl();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $employee = Employee::factory()->create();
    $department = Department::factory()->create();
    $this->actingAs($admin)->post(route('attendance.store'), ['employee_id' => $employee->id, 'department_id' => $department->id, 'work_date' => today()->toDateString(), 'regular_minutes' => 480, 'overtime_minutes' => 0])->assertSessionHasErrors('employee_id');
    $this->assertDatabaseCount('attendance_entries', 0);
});
