<?php

use App\Shared\Support\PermissionCatalog;

test('the permission catalog includes access control and payroll permissions', function () {
    expect(PermissionCatalog::all())->toContain(
        'roles.view',
        'permissions.assign',
        'payroll.release',
        'audit-logs.view',
    );
});

test('auditor grants stay read only', function () {
    $auditorPermissions = PermissionCatalog::rolePermissions()['Auditor'];

    expect($auditorPermissions)->toContain('roles.view', 'payroll.view', 'audit-logs.view');
    expect($auditorPermissions)->not->toContain('roles.create', 'payroll.release', 'permissions.assign');
});
