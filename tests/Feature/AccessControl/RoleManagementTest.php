<?php

use App\Features\AccessControl\Models\Role;
use App\Shared\Enums\SystemRole;

test('system administrators can create a custom role', function () {
    seedAccessControl();

    $admin = userWithRole(SystemRole::SystemAdministrator->value);

    $this->actingAs($admin)
        ->post(route('access-control.roles.store'), [
            'name' => 'Benefits Analyst',
            'permissions' => ['dashboard.view', 'reports.view'],
        ])
        ->assertRedirect(route('access-control.roles.index'));

    $role = Role::query()->where('name', 'Benefits Analyst')->first();

    expect($role)->not->toBeNull();
    expect($role?->permissions->pluck('name')->all())->toEqualCanonicalizing([
        'dashboard.view',
        'reports.view',
    ]);
    $this->assertDatabaseHas('audit_logs', [
        'action' => 'role.created',
        'actor_id' => $admin->id,
    ]);
});

test('system administrators can rename a custom role', function () {
    seedAccessControl();

    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $role = Role::query()->create(['name' => 'Temp Role', 'guard_name' => 'web']);

    $this->actingAs($admin)
        ->put(route('access-control.roles.update', $role), [
            'name' => 'Renamed Role',
        ])
        ->assertRedirect(route('access-control.roles.edit', $role));

    expect($role->refresh()->name)->toBe('Renamed Role');
});

test('system roles cannot be renamed', function () {
    seedAccessControl();

    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $role = Role::query()->where('name', SystemRole::Employee->value)->firstOrFail();

    $this->actingAs($admin)
        ->put(route('access-control.roles.update', $role), [
            'name' => 'Staff',
        ])
        ->assertForbidden();

    expect($role->refresh()->name)->toBe(SystemRole::Employee->value);
});

test('system roles cannot be deleted', function () {
    seedAccessControl();

    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $role = Role::query()->where('name', SystemRole::Auditor->value)->firstOrFail();

    $this->actingAs($admin)
        ->delete(route('access-control.roles.destroy', $role))
        ->assertForbidden();

    $this->assertDatabaseHas('roles', [
        'id' => $role->id,
        'name' => SystemRole::Auditor->value,
    ]);
});

test('role name is required', function () {
    seedAccessControl();

    $this->actingAs(userWithRole(SystemRole::SystemAdministrator->value))
        ->from(route('access-control.roles.create'))
        ->post(route('access-control.roles.store'), [
            'name' => '',
        ])
        ->assertRedirect(route('access-control.roles.create'))
        ->assertSessionHasErrors('name');
});
