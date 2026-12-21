<?php

use App\Features\AccessControl\Models\Role;
use App\Shared\Enums\SystemRole;

test('role policy grants follow permissions', function () {
    seedAccessControl();

    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $auditor = userWithRole(SystemRole::Auditor->value);
    $employee = userWithRole(SystemRole::Employee->value);
    $systemRole = Role::query()->where('name', SystemRole::Employee->value)->firstOrFail();
    $customRole = Role::query()->create(['name' => 'Custom Role', 'guard_name' => 'web']);

    expect($admin->can('viewAny', Role::class))->toBeTrue();
    expect($admin->can('create', Role::class))->toBeTrue();
    expect($admin->can('update', $customRole))->toBeTrue();
    expect($admin->can('update', $systemRole))->toBeFalse();
    expect($admin->can('delete', $systemRole))->toBeFalse();
    expect($admin->can('assign', Role::class))->toBeTrue();

    expect($auditor->can('viewAny', Role::class))->toBeTrue();
    expect($auditor->can('create', Role::class))->toBeFalse();
    expect($auditor->can('assign', Role::class))->toBeFalse();

    expect($employee->can('viewAny', Role::class))->toBeFalse();
    expect($employee->can('create', Role::class))->toBeFalse();
});
