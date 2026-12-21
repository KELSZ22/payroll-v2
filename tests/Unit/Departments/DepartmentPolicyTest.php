<?php

use App\Features\Departments\Models\Department;

test('descendant checks use the materialized department path', function () {
    $it = new Department;
    $it->id = 3;
    $it->path = '/3/';

    $frontend = new Department;
    $frontend->id = 8;
    $frontend->path = '/3/8/';

    $finance = new Department;
    $finance->id = 4;
    $finance->path = '/4/';

    expect($frontend->isDescendantOf($it))->toBeTrue();
    expect($it->isDescendantOf($frontend))->toBeFalse();
    expect($finance->isDescendantOf($it))->toBeFalse();
});
