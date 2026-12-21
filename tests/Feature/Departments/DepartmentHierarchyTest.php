<?php

use App\Features\Departments\Models\Department;
use App\Shared\Enums\DepartmentStatus;
use App\Shared\Enums\SystemRole;

test('a department cannot be moved under one of its descendants', function () {
    seedAccessControl();

    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $it = Department::query()->where('code', 'IT')->firstOrFail();
    $frontend = Department::query()->where('code', 'IT-FE')->firstOrFail();

    $this->actingAs($admin)
        ->from(route('departments.edit', $it))
        ->put(route('departments.update', $it), [
            'name' => $it->name,
            'code' => $it->code,
            'parent_id' => $frontend->id,
            'status' => DepartmentStatus::Active->value,
        ])
        ->assertRedirect(route('departments.edit', $it))
        ->assertSessionHasErrors('parent_id');

    expect($it->refresh()->parent_id)->toBeNull();
});

test('department nesting cannot exceed the configured depth', function () {
    seedAccessControl();
    config(['departments.max_depth' => 1]);

    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $development = Department::query()->where('code', 'IT-DEV')->firstOrFail();

    $this->actingAs($admin)
        ->from(route('departments.create'))
        ->post(route('departments.store'), [
            'name' => 'Too Deep',
            'code' => 'IT-DEEP',
            'parent_id' => $development->id,
            'status' => DepartmentStatus::Active->value,
        ])
        ->assertRedirect(route('departments.create'))
        ->assertSessionHasErrors('parent_id');

    $this->assertDatabaseMissing('departments', ['code' => 'IT-DEEP']);
});

test('moving a department rebuilds descendant paths', function () {
    seedAccessControl();

    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $development = Department::query()->where('code', 'IT-DEV')->firstOrFail();
    $frontend = Department::query()->where('code', 'IT-FE')->firstOrFail();
    $operations = Department::query()->where('code', 'OPS')->firstOrFail();

    $this->actingAs($admin)
        ->put(route('departments.update', $development), [
            'name' => $development->name,
            'code' => $development->code,
            'parent_id' => $operations->id,
            'status' => DepartmentStatus::Active->value,
        ])
        ->assertRedirect(route('departments.show', $development));

    $development->refresh();
    $frontend->refresh();

    expect($development->parent_id)->toBe($operations->id);
    expect($development->path)->toBe($operations->path.$development->id.'/');
    expect($frontend->path)->toBe($development->path.$frontend->id.'/');
    expect($frontend->depth)->toBe($development->depth + 1);
});
