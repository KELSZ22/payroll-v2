<?php

use App\Models\User;
use App\Shared\Enums\SystemRole;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    seedAccessControl();

    $user = userWithRole(SystemRole::Employee->value);
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('authenticated users without dashboard permission cannot visit the dashboard', function () {
    seedAccessControl();

    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertForbidden();
});
