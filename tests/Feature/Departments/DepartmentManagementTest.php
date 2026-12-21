<?php

use App\Features\Departments\Models\Department;
use App\Features\Departments\Models\DepartmentBudget;
use App\Shared\Enums\DepartmentStatus;
use App\Shared\Enums\SystemRole;

test('system administrators can create a nested department', function () {
    seedAccessControl();

    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $it = Department::query()->where('code', 'IT')->firstOrFail();

    $this->actingAs($admin)
        ->post(route('departments.store'), [
            'name' => 'Platform',
            'code' => 'IT-PLT',
            'parent_id' => $it->id,
            'status' => DepartmentStatus::Active->value,
            'requires_payroll_approval' => true,
        ])
        ->assertRedirect();

    $department = Department::query()->where('code', 'IT-PLT')->first();

    expect($department)->not->toBeNull();
    expect($department?->parent_id)->toBe($it->id);
    expect($department?->depth)->toBe(1);
    expect($department?->path)->toBe($it->path.$department?->id.'/');
    $this->assertDatabaseHas('audit_logs', [
        'action' => 'department.created',
        'actor_id' => $admin->id,
    ]);
});

test('system administrators can update a department', function () {
    seedAccessControl();

    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $payroll = Department::query()->where('code', 'FIN-PAY')->firstOrFail();

    $this->actingAs($admin)
        ->put(route('departments.update', $payroll), [
            'name' => 'Payroll Operations',
            'code' => 'FIN-PAY',
            'parent_id' => $payroll->parent_id,
            'status' => DepartmentStatus::Inactive->value,
            'requires_payroll_approval' => false,
            'description' => 'Handles payroll processing.',
        ])
        ->assertRedirect(route('departments.show', $payroll));

    expect($payroll->refresh()->name)->toBe('Payroll Operations');
    expect($payroll->status)->toBe(DepartmentStatus::Inactive);
    expect($payroll->requires_payroll_approval)->toBeFalse();
});

test('departments are archived instead of deleted', function () {
    seedAccessControl();

    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $department = Department::factory()->create();

    $this->actingAs($admin)
        ->post(route('departments.archive', $department))
        ->assertRedirect(route('departments.show', $department));

    expect($department->refresh()->status)->toBe(DepartmentStatus::Archived);
    $this->assertModelExists($department);

    $this->actingAs($admin)
        ->delete(route('departments.restore', $department))
        ->assertRedirect(route('departments.show', $department));

    expect($department->refresh()->status)->toBe(DepartmentStatus::Active);
});

test('a department with active children cannot be archived', function () {
    seedAccessControl();

    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $it = Department::query()->where('code', 'IT')->firstOrFail();

    $this->actingAs($admin)
        ->from(route('departments.show', $it))
        ->post(route('departments.archive', $it))
        ->assertRedirect(route('departments.show', $it))
        ->assertSessionHasErrors('department');

    expect($it->refresh()->status)->toBe(DepartmentStatus::Active);
});

test('department name and code are required', function () {
    seedAccessControl();

    $this->actingAs(userWithRole(SystemRole::SystemAdministrator->value))
        ->post(route('departments.store'), [])
        ->assertSessionHasErrors(['name', 'code', 'status']);
});

test('system administrators can save a department budget', function () {
    seedAccessControl();

    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $finance = Department::query()->where('code', 'FIN')->firstOrFail();

    $this->actingAs($admin)
        ->post(route('departments.budgets.store', $finance), [
            'fiscal_year' => 2026,
            'amount' => 150000,
            'labor_cost_allocation' => 90000,
            'notes' => 'Annual allocation',
        ])
        ->assertRedirect();

    $budget = DepartmentBudget::query()
        ->where('department_id', $finance->id)
        ->where('fiscal_year', 2026)
        ->first();

    expect($budget)->not->toBeNull();
    expect($budget?->amount)->toBe('150000.00');
});
