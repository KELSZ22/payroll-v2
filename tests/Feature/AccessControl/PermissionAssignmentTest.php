<?php

use App\Features\AccessControl\Models\Role;
use App\Models\User;
use App\Shared\Enums\SystemRole;

test('system administrators can sync permissions for a custom role', function () {
    seedAccessControl();

    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $role = Role::query()->create(['name' => 'Leave Clerk', 'guard_name' => 'web']);

    $this->actingAs($admin)
        ->put(route('access-control.roles.permissions.sync', $role), [
            'permissions' => ['dashboard.view', 'leave.view'],
        ])
        ->assertRedirect();

    expect($role->refresh()->permissions->pluck('name')->all())->toEqualCanonicalizing([
        'dashboard.view',
        'leave.view',
    ]);
});

test('system administrators can assign roles to a user', function () {
    seedAccessControl();

    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $user = User::factory()->create();

    $this->actingAs($admin)
        ->put(route('access-control.assignments.update', $user), [
            'roles' => [SystemRole::HrOfficer->value],
        ])
        ->assertRedirect(route('access-control.assignments.index', ['user_id' => $user->id]));

    expect($user->refresh()->hasRole(SystemRole::HrOfficer->value))->toBeTrue();
    $this->assertDatabaseHas('audit_logs', [
        'action' => 'user.roles_synced',
        'actor_id' => $admin->id,
    ]);
});

test('employees cannot assign roles', function () {
    seedAccessControl();

    $employee = userWithRole(SystemRole::Employee->value);
    $user = User::factory()->create();

    $this->actingAs($employee)
        ->put(route('access-control.assignments.update', $user), [
            'roles' => [SystemRole::HrOfficer->value],
        ])
        ->assertForbidden();

    expect($user->refresh()->hasRole(SystemRole::HrOfficer->value))->toBeFalse();
});
