<?php

use App\Features\AccessControl\Models\Role;
use App\Models\User;
use App\Shared\Enums\SystemRole;

test('users cannot grant permissions they do not hold', function () {
    seedAccessControl();

    $actor = User::factory()->create();
    $actor->givePermissionTo(['roles.create', 'dashboard.view']);

    $this->actingAs($actor)
        ->post(route('access-control.roles.store'), [
            'name' => 'Escalated Role',
            'permissions' => ['dashboard.view', 'payroll.release'],
        ])
        ->assertForbidden();

    $this->assertDatabaseMissing('roles', [
        'name' => 'Escalated Role',
    ]);
});

test('users cannot assign a role that contains permissions they lack', function () {
    seedAccessControl();

    $actor = User::factory()->create();
    $actor->givePermissionTo(['roles.assign', 'dashboard.view', 'employees.view']);

    $target = User::factory()->create();

    $this->actingAs($actor)
        ->put(route('access-control.assignments.update', $target), [
            'roles' => [SystemRole::SystemAdministrator->value],
        ])
        ->assertForbidden();

    expect($target->refresh()->hasRole(SystemRole::SystemAdministrator->value))->toBeFalse();
});

test('system administrator permissions cannot be reduced', function () {
    seedAccessControl();

    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $role = Role::query()->where('name', SystemRole::SystemAdministrator->value)->firstOrFail();

    $this->actingAs($admin)
        ->put(route('access-control.roles.permissions.sync', $role), [
            'permissions' => ['dashboard.view'],
        ])
        ->assertForbidden();

    expect($role->refresh()->hasPermissionTo('payroll.release'))->toBeTrue();
    expect($role->permissions->count())->toBeGreaterThan(1);
});
