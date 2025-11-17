<?php

declare(strict_types=1);

use Salahmyn\Terminatable\TerminatableServiceProvider;

describe('Service Provider', function () {
    it('is registered', function () {
        $providers = app()->getLoadedProviders();
        expect($providers)->toHaveKey(TerminatableServiceProvider::class);
    });

    it('merges configuration', function () {
        expect(config('terminatable'))->toBeArray();
        expect(config('terminatable.starting_field'))->toBe('started_at');
        expect(config('terminatable.ending_field'))->toBe('ended_at');
        expect(config('terminatable.auto_cast_dates'))->toBeTrue();
        expect(config('terminatable.exclude_archived_by_default'))->toBeFalse();
    });

    it('has publishable config file', function () {
        $provider = app(TerminatableServiceProvider::class);

        // Get publishable groups
        $publishGroups = $provider::$publishes;

        expect($publishGroups)->toBeArray();
    });
});

describe('Configuration Values', function () {
    it('has correct default starting field', function () {
        expect(config('terminatable.starting_field'))->toBe('started_at');
    });

    it('has correct default ending field', function () {
        expect(config('terminatable.ending_field'))->toBe('ended_at');
    });

    it('has auto cast dates enabled by default', function () {
        expect(config('terminatable.auto_cast_dates'))->toBeTrue();
    });

    it('has exclude archived by default disabled', function () {
        expect(config('terminatable.exclude_archived_by_default'))->toBeFalse();
    });
});
