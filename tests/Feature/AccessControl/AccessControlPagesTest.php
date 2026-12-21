<?php

use App\Shared\Enums\SystemRole;

test('guests are redirected from access control pages', function () {
    $this->get(route('access-control.index'))
        ->assertRedirect(route('login'));
});

test('employees cannot view access control pages', function () {
    seedAccessControl();

    $this->actingAs(userWithRole(SystemRole::Employee->value))
        ->get(route('access-control.index'))
        ->assertForbidden();
});

test('system administrators can view access control pages', function (string $route) {
    seedAccessControl();

    $this->actingAs(userWithRole(SystemRole::SystemAdministrator->value))
        ->get(route($route))
        ->assertOk();
})->with([
    'access-control.index',
    'access-control.roles.index',
    'access-control.roles.create',
    'access-control.permissions.index',
    'access-control.assignments.index',
    'access-control.scopes.index',
]);

test('auditors can view roles and permissions but cannot open assignments', function () {
    seedAccessControl();

    $auditor = userWithRole(SystemRole::Auditor->value);

    $this->actingAs($auditor)
        ->get(route('access-control.roles.index'))
        ->assertOk();

    $this->actingAs($auditor)
        ->get(route('access-control.permissions.index'))
        ->assertOk();

    $this->actingAs($auditor)
        ->get(route('access-control.assignments.index'))
        ->assertForbidden();
});
