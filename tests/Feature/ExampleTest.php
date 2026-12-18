<?php

declare(strict_types=1);

use RefactorCircus\Callsheet\Callsheet;

it('resolves the singleton', function () {
    expect(app(Callsheet::class))->toBeInstanceOf(Callsheet::class);
});

it('returns the same instance from the container', function () {
    expect(app(Callsheet::class))->toBe(app(Callsheet::class));
});

it('merges the package config', function () {
    expect(config('callsheet.placeholder'))->toBe('default');
});

it('loads the package translations', function () {
    expect(trans('callsheet::messages.placeholder'))->toBe('Callsheet placeholder translation.');
});

it('registers the artisan command', function () {
    $this->artisan('callsheet:placeholder')
        ->expectsOutputToContain('Callsheet placeholder command executed.')
        ->assertSuccessful();
});
