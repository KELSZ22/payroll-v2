<?php

use App\Features\AccessControl\Models\AccessScopeAssignment;
use App\Features\Departments\Models\Department;
use App\Shared\Enums\AccessScopeType;
use App\Shared\Enums\DepartmentStatus;
use App\Shared\Enums\SystemRole;

test('guests are redirected from department pages', function () {
    $this->get(route('departments.index'))
        ->assertRedirect(route('login'));
});

test('employees cannot view departments', function () {
    seedAccessControl();

    $this->actingAs(userWithRole(SystemRole::Employee->value))
        ->get(route('departments.index'))
        ->assertForbidden();
});

test('system administrators can view department pages', function () {
    seedAccessControl();

    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $department = Department::query()->where('code', 'IT')->firstOrFail();

    $this->actingAs($admin)
        ->get(route('departments.index'))
        ->assertOk();

    $this->actingAs($admin)
        ->get(route('departments.show', $department))
        ->assertOk();
});

test('department managers cannot view departments outside their scope', function () {
    seedAccessControl();

    $manager = userWithRole(SystemRole::DepartmentManager->value);
    $it = Department::query()->where('code', 'IT')->firstOrFail();
    $finance = Department::query()->where('code', 'FIN')->firstOrFail();

    $assignment = AccessScopeAssignment::factory()->ofType(AccessScopeType::AssignedDepartments)->create([
        'user_id' => $manager->id,
    ]);
    $assignment->departments()->sync([$it->id]);

    $this->actingAs($manager)
        ->get(route('departments.show', $it))
        ->assertOk();

    $this->actingAs($manager)
        ->get(route('departments.show', $finance))
        ->assertForbidden();
});

test('assigned department scopes do not grant descendant department pages', function () {
    seedAccessControl();

    $manager = userWithRole(SystemRole::DepartmentManager->value);
    $it = Department::query()->where('code', 'IT')->firstOrFail();
    $frontend = Department::query()->where('code', 'IT-FE')->firstOrFail();

    $assignment = AccessScopeAssignment::factory()->ofType(AccessScopeType::AssignedDepartments)->create([
        'user_id' => $manager->id,
    ]);
    $assignment->departments()->sync([$it->id]);

    $this->actingAs($manager)
        ->get(route('departments.show', $frontend))
        ->assertForbidden();
});

test('hr directors can view departments but cannot create them', function () {
    seedAccessControl();

    $director = userWithRole(SystemRole::HrDirector->value);

    $this->actingAs($director)
        ->get(route('departments.index'))
        ->assertOk();

    $this->actingAs($director)
        ->post(route('departments.store'), [
            'name' => 'Legal',
            'code' => 'LEG',
            'status' => DepartmentStatus::Active->value,
        ])
        ->assertForbidden();
});
