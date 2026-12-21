<?php

use App\Features\AccessControl\Models\AccessScopeAssignment;
use App\Features\Compensation\Models\CompensationRate;
use App\Features\Departments\Models\Department;
use App\Features\Departments\Models\DepartmentAssignment;
use App\Features\Employees\Models\Employee;
use App\Shared\Enums\AccessScopeType;
use App\Shared\Enums\SystemRole;
use Inertia\Testing\AssertableInertia as Assert;

test('compensation rates require independent approval and preserve effective dated versions', function () {
    seedAccessControl();
    $creator = userWithRole(SystemRole::SystemAdministrator->value);
    $approver = userWithRole(SystemRole::FinanceDirector->value);
    $employee = Employee::factory()->create();
    $payload = ['employee_id' => $employee->id, 'effective_on' => '2026-01-01', 'currency' => 'USD', 'hourly_rate' => '123.45', 'overtime_multiplier_bps' => 12500, 'reason' => 'Initial rate'];
    $this->actingAs($creator)->post(route('compensation.store'), [...$payload, 'status' => 'approved'])->assertRedirect()->assertSessionHasNoErrors();
    $rate = CompensationRate::query()->firstOrFail();
    expect($rate->status)->toBe('pending');
    expect($rate->hourly_rate_minor)->toBe(12345);
    $this->post(route('compensation.approve', $rate))->assertSessionHasErrors('compensation');
    $this->actingAs($approver)->post(route('compensation.approve', $rate))->assertRedirect()->assertSessionHasNoErrors();
    expect($rate->refresh()->status)->toBe('approved');
    $this->actingAs($creator)->post(route('compensation.store'), [...$payload, 'effective_on' => '2026-06-01', 'hourly_rate' => '150.00', 'reason' => 'Promotion'])->assertRedirect()->assertSessionHasNoErrors();
    $this->assertDatabaseCount('compensation_rates', 2);
    expect($rate->refresh()->hourly_rate_minor)->toBe(12345);
    expect(fn () => $rate->update(['hourly_rate_minor' => 1]))->toThrow(RuntimeException::class);
    $this->assertDatabaseHas('audit_logs', ['action' => 'compensation.approved', 'auditable_id' => $rate->id]);
});

test('employees cannot change compensation and payroll officers cannot change rates through payroll permissions', function () {
    seedAccessControl();
    $officer = userWithRole(SystemRole::PayrollOfficer->value);
    $employee = userWithRole(SystemRole::Employee->value);
    $this->actingAs($officer)->post(route('compensation.store'), [])->assertForbidden();
    $this->actingAs($employee)->get(route('compensation.index'))->assertForbidden();
    $this->post(route('compensation.store'), [])->assertForbidden();
});

test('pay rate approval cannot change the approvers own compensation', function () {
    seedAccessControl();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $employee = Employee::factory()->create(['user_id' => $admin->id]);
    $rate = CompensationRate::factory()->for($employee)->create();
    $this->actingAs($admin)->post(route('compensation.approve', $rate))->assertSessionHasErrors('compensation');
    expect($rate->refresh()->status)->toBe('pending');
});

test('a limited scope cannot read create or approve another departments rates', function () {
    seedAccessControl();
    $actor = userWithRole(SystemRole::SystemAdministrator->value);
    $department = Department::factory()->create();
    $scope = AccessScopeAssignment::factory()->create(['user_id' => $actor->id, 'scope_type' => AccessScopeType::SpecificDepartments]);
    $scope->departments()->attach($department);
    $rate = CompensationRate::factory()->create();
    DepartmentAssignment::factory()->create(['employee_id' => $rate->employee_id]);
    $this->actingAs($actor)->get(route('compensation.index'))->assertInertia(fn (Assert $page) => $page->has('rates.data', 0));
    $this->post(route('compensation.approve', $rate))->assertForbidden();
    $this->post(route('compensation.store'), ['employee_id' => $rate->employee_id, 'effective_on' => '2026-01-01', 'currency' => 'USD', 'hourly_rate' => '100.00', 'overtime_multiplier_bps' => 12500, 'reason' => 'Unauthorized'])->assertForbidden();
});

test('pay rates reject overprecision and duplicate effective dates', function () {
    seedAccessControl();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $employee = Employee::factory()->create();
    $payload = ['employee_id' => $employee->id, 'effective_on' => '2026-01-01', 'currency' => 'USD', 'hourly_rate' => '10.999', 'overtime_multiplier_bps' => 12500, 'reason' => 'Initial rate'];
    $this->actingAs($admin)->post(route('compensation.store'), $payload)->assertSessionHasErrors('hourly_rate');
    $this->post(route('compensation.store'), [...$payload, 'hourly_rate' => '10.00'])->assertRedirect()->assertSessionHasNoErrors();
    $this->post(route('compensation.store'), [...$payload, 'hourly_rate' => '20.00'])->assertSessionHasErrors('effective_on');
    $this->assertDatabaseCount('compensation_rates', 1);
});

test('pending rates can be corrected but approved rates require a new effective date', function () {
    seedAccessControl();
    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $rate = CompensationRate::factory()->create();
    $payload = ['employee_id' => $rate->employee_id, 'effective_on' => $rate->effective_on->toDateString(), 'currency' => 'USD', 'hourly_rate' => '150.25', 'overtime_multiplier_bps' => 15000, 'reason' => 'Correct proposed rate'];
    $this->actingAs($admin)->put(route('compensation.update', $rate), $payload)->assertRedirect()->assertSessionHasNoErrors();
    expect($rate->refresh()->hourly_rate_minor)->toBe(15025);
    expect($rate->created_by)->toBe($admin->id);
    $approver = userWithRole(SystemRole::FinanceDirector->value);
    $this->actingAs($approver)->post(route('compensation.approve', $rate))->assertRedirect()->assertSessionHasNoErrors();
    $this->actingAs($admin)->put(route('compensation.update', $rate), [...$payload, 'hourly_rate' => '200.00'])->assertSessionHasErrors('compensation');
    expect($rate->refresh()->hourly_rate_minor)->toBe(15025);
});
