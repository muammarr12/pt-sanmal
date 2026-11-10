<?php

use Illuminate\\Support\\Facades\\Route;

it('does not register a standalone location detail route', function () {
    expect(Route::has('admin.locations.show'))->toBeFalse();
});

it('keeps the client-owned location management routes available', function () {
    expect(Route::has('admin.locations.index'))->toBeTrue()
        ->and(Route::has('admin.locations.create'))->toBeTrue()
        ->and(Route::has('admin.locations.store'))->toBeTrue()
        ->and(Route::has('admin.locations.edit'))->toBeTrue()
        ->and(Route::has('admin.locations.update'))->toBeTrue();
});
