<?php

use App\Features\Departments\Models\Department;
use App\Features\Departments\Models\DepartmentAssignment;
use App\Features\Departments\Models\DepartmentManager;
use App\Features\Departments\Models\DepartmentTransfer;
use App\Features\Employees\Models\Employee;
use App\Shared\Enums\DepartmentAssignmentType;
use App\Shared\Enums\DepartmentManagerRole;
use App\Shared\Enums\SystemRole;

test('system administrators can assign managers and supervisors', function () {
    seedAccessControl();

    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $managerUser = userWithRole(SystemRole::DepartmentManager->value);
    $supervisor = userWithRole(SystemRole::TeamLeader->value);
    $it = Department::query()->where('code', 'IT')->firstOrFail();

    $this->actingAs($admin)
        ->post(route('departments.managers.store', $it), [
            'user_id' => $managerUser->id,
            'role' => DepartmentManagerRole::Manager->value,
            'is_primary' => true,
            'starts_on' => now()->toDateString(),
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->post(route('departments.managers.store', $it), [
            'user_id' => $supervisor->id,
            'role' => DepartmentManagerRole::Supervisor->value,
            'starts_on' => now()->toDateString(),
        ])
        ->assertRedirect();

    expect(DepartmentManager::query()->where('department_id', $it->id)->count())->toBe(2);
});

test('employees can hold a primary and a secondary department assignment', function () {
    seedAccessControl();

    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $employee = Employee::factory()->create();
    $frontend = Department::query()->where('code', 'IT-FE')->firstOrFail();
    $support = Department::query()->where('code', 'IT-SUP')->firstOrFail();

    $this->actingAs($admin)
        ->post(route('departments.members.store', $frontend), [
            'employee_id' => $employee->id,
            'assignment_type' => DepartmentAssignmentType::Primary->value,
            'starts_on' => now()->toDateString(),
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->post(route('departments.members.store', $support), [
            'employee_id' => $employee->id,
            'assignment_type' => DepartmentAssignmentType::Secondary->value,
            'starts_on' => now()->toDateString(),
        ])
        ->assertRedirect();

    expect($employee->assignments()->active()->count())->toBe(2);
});

test('an employee cannot have two active primary departments', function () {
    seedAccessControl();

    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $employee = Employee::factory()->create();
    $frontend = Department::query()->where('code', 'IT-FE')->firstOrFail();
    $backend = Department::query()->where('code', 'IT-BE')->firstOrFail();

    DepartmentAssignment::factory()->create([
        'employee_id' => $employee->id,
        'department_id' => $frontend->id,
        'assignment_type' => DepartmentAssignmentType::Primary,
    ]);

    $this->actingAs($admin)
        ->from(route('departments.show', $backend))
        ->post(route('departments.members.store', $backend), [
            'employee_id' => $employee->id,
            'assignment_type' => DepartmentAssignmentType::Primary->value,
            'starts_on' => now()->toDateString(),
        ])
        ->assertRedirect(route('departments.show', $backend))
        ->assertSessionHasErrors('assignment_type');
});

test('employee transfers keep effective-dated history', function () {
    seedAccessControl();

    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $employee = Employee::factory()->create();
    $frontend = Department::query()->where('code', 'IT-FE')->firstOrFail();
    $backend = Department::query()->where('code', 'IT-BE')->firstOrFail();

    $assignment = DepartmentAssignment::factory()->create([
        'employee_id' => $employee->id,
        'department_id' => $frontend->id,
        'assignment_type' => DepartmentAssignmentType::Primary,
    ]);

    $this->actingAs($admin)
        ->post(route('departments.transfers.store', $frontend), [
            'employee_id' => $employee->id,
            'to_department_id' => $backend->id,
            'effective_on' => now()->toDateString(),
            'reason' => 'Team rebalance',
        ])
        ->assertRedirect();

    expect($assignment->refresh()->ends_on?->toDateString())->toBe(now()->toDateString());
    $this->assertDatabaseHas('department_assignments', [
        'employee_id' => $employee->id,
        'department_id' => $backend->id,
        'assignment_type' => DepartmentAssignmentType::Primary->value,
        'ends_on' => null,
    ]);
    $this->assertDatabaseHas('department_transfers', [
        'employee_id' => $employee->id,
        'from_department_id' => $frontend->id,
        'to_department_id' => $backend->id,
        'reason' => 'Team rebalance',
        'transferred_by' => $admin->id,
    ]);
    expect(DepartmentTransfer::query()->count())->toBe(1);
});

test('auditors cannot assign department members', function () {
    seedAccessControl();

    $auditor = userWithRole(SystemRole::Auditor->value);
    $employee = Employee::factory()->create();
    $it = Department::query()->where('code', 'IT')->firstOrFail();

    $this->actingAs($auditor)
        ->post(route('departments.members.store', $it), [
            'employee_id' => $employee->id,
            'assignment_type' => DepartmentAssignmentType::Secondary->value,
            'starts_on' => now()->toDateString(),
        ])
        ->assertForbidden();
});
