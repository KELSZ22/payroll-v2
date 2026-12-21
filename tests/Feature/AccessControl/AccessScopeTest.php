<?php

use App\Features\AccessControl\Models\AccessScopeAssignment;
use App\Features\AccessControl\Services\AccessScopeService;
use App\Features\Departments\Models\Department;
use App\Shared\Enums\AccessScopeType;
use App\Shared\Enums\SystemRole;

test('assigned department scopes do not include sibling departments', function () {
    seedAccessControl();

    $manager = userWithRole(SystemRole::DepartmentManager->value);
    $it = Department::query()->where('code', 'IT')->firstOrFail();
    $finance = Department::query()->where('code', 'FIN')->firstOrFail();

    $assignment = AccessScopeAssignment::factory()->ofType(AccessScopeType::AssignedDepartments)->create([
        'user_id' => $manager->id,
    ]);
    $assignment->departments()->sync([$it->id]);

    $scopes = app(AccessScopeService::class);

    expect($scopes->canAccessDepartment($manager, $it))->toBeTrue();
    expect($scopes->canAccessDepartment($manager, $finance))->toBeFalse();
    expect($manager->can('view', $it))->toBeTrue();
    expect($manager->can('view', $finance))->toBeFalse();
});

test('assigned department scopes do not automatically include descendants', function () {
    seedAccessControl();

    $manager = userWithRole(SystemRole::DepartmentManager->value);
    $it = Department::query()->where('code', 'IT')->firstOrFail();
    $frontend = Department::query()->where('code', 'IT-FE')->firstOrFail();

    $assignment = AccessScopeAssignment::factory()->ofType(AccessScopeType::AssignedDepartments)->create([
        'user_id' => $manager->id,
    ]);
    $assignment->departments()->sync([$it->id]);

    $scopes = app(AccessScopeService::class);

    expect($scopes->canAccessDepartment($manager, $it))->toBeTrue();
    expect($scopes->canAccessDepartment($manager, $frontend))->toBeFalse();
});

test('assigned and descendants scopes include nested departments', function () {
    seedAccessControl();

    $manager = userWithRole(SystemRole::HrManager->value);
    $it = Department::query()->where('code', 'IT')->firstOrFail();
    $frontend = Department::query()->where('code', 'IT-FE')->firstOrFail();
    $finance = Department::query()->where('code', 'FIN')->firstOrFail();

    $assignment = AccessScopeAssignment::factory()->ofType(AccessScopeType::AssignedAndDescendants)->create([
        'user_id' => $manager->id,
    ]);
    $assignment->departments()->sync([$it->id]);

    $scopes = app(AccessScopeService::class);

    expect($scopes->canAccessDepartment($manager, $frontend))->toBeTrue();
    expect($scopes->canAccessDepartment($manager, $finance))->toBeFalse();
});

test('expired scopes fall back to own records', function () {
    seedAccessControl();

    $manager = userWithRole(SystemRole::DepartmentManager->value);
    $it = Department::query()->where('code', 'IT')->firstOrFail();

    $assignment = AccessScopeAssignment::factory()->expired()->ofType(AccessScopeType::AssignedDepartments)->create([
        'user_id' => $manager->id,
    ]);
    $assignment->departments()->sync([$it->id]);

    expect(app(AccessScopeService::class)->canAccessDepartment($manager, $it))->toBeFalse();
});

test('system administrators can create an access scope assignment', function () {
    seedAccessControl();

    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $employee = userWithRole(SystemRole::Employee->value);
    $payroll = Department::query()->where('code', 'FIN-PAY')->firstOrFail();

    $this->actingAs($admin)
        ->post(route('access-control.scopes.store'), [
            'user_id' => $employee->id,
            'scope_type' => AccessScopeType::SpecificDepartments->value,
            'department_ids' => [$payroll->id],
        ])
        ->assertRedirect(route('access-control.scopes.index'));

    $this->assertDatabaseHas('access_scope_assignments', [
        'user_id' => $employee->id,
        'scope_type' => AccessScopeType::SpecificDepartments->value,
    ]);
});
