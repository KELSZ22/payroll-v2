<?php

use App\Features\AuditLogs\Models\AuditLog;
use App\Shared\Enums\SystemRole;

test('role creation writes an append-only audit log', function () {
    seedAccessControl();

    $admin = userWithRole(SystemRole::SystemAdministrator->value);

    $this->actingAs($admin)
        ->post(route('access-control.roles.store'), [
            'name' => 'Audit Role',
            'permissions' => ['dashboard.view'],
        ])
        ->assertRedirect();

    $log = AuditLog::query()->where('action', 'role.created')->latest('id')->first();

    expect($log)->not->toBeNull();
    expect($log?->actor_id)->toBe($admin->id);
    expect($log?->new_values['name'] ?? null)->toBe('Audit Role');
});

test('audit logs cannot be updated', function () {
    $log = AuditLog::factory()->create();

    $log->action = 'tampered';
    $log->save();
})->throws(RuntimeException::class, 'Audit logs are append-only.');

test('audit logs cannot be deleted', function () {
    $log = AuditLog::factory()->create();

    $log->delete();
})->throws(RuntimeException::class, 'Audit logs are append-only.');
