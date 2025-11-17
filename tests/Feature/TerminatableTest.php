<?php

declare(strict_types=1);

use Carbon\Carbon;
use Illuminate\Support\Facades\Date;
use Salahmyn\Terminatable\Tests\Models\Position;
use Salahmyn\Terminatable\Tests\Models\Subscription;

beforeEach(function () {
    Carbon::setTestNow('2024-06-15 12:00:00');
});

afterEach(function () {
    Carbon::setTestNow();
});

describe('Field Accessors', function () {
    it('returns default starting field name', function () {
        $subscription = new Subscription();
        expect($subscription->getStartingField())->toBe('started_at');
    });

    it('returns default ending field name', function () {
        $subscription = new Subscription();
        expect($subscription->getEndingField())->toBe('ended_at');
    });

    it('returns custom starting field name', function () {
        $position = new Position();
        expect($position->getStartingField())->toBe('effective_from');
    });

    it('returns custom ending field name', function () {
        $position = new Position();
        expect($position->getEndingField())->toBe('effective_until');
    });
});

describe('Trait Initialization', function () {
    it('initializes trait and casts date fields', function () {
        $subscription = new Subscription([
            'user_id' => 1,
            'plan' => 'basic',
            'started_at' => '2024-01-01 00:00:00',
            'ended_at' => '2024-12-31 23:59:59',
        ]);

        // Trigger initialization
        $subscription->initializeTerminatable();

        $casts = $subscription->getCasts();
        expect($casts)->toHaveKey('started_at', 'datetime');
        expect($casts)->toHaveKey('ended_at', 'datetime');
    });

    it('initializes trait with custom field names', function () {
        $position = new Position([
            'employee_id' => 1,
            'title' => 'Developer',
            'salary' => 50000,
        ]);

        $position->initializeTerminatable();

        $casts = $position->getCasts();
        expect($casts)->toHaveKey('effective_from', 'datetime');
        expect($casts)->toHaveKey('effective_until', 'datetime');
    });
});

describe('Scope: currentRecords', function () {
    it('returns records with null ended_at', function () {
        Subscription::create([
            'user_id' => 1,
            'plan' => 'basic',
            'started_at' => now()->subDays(10),
            'ended_at' => null,
        ]);

        Subscription::create([
            'user_id' => 1,
            'plan' => 'premium',
            'started_at' => now()->subDays(5),
            'ended_at' => now()->addDays(5),
        ]);

        Subscription::create([
            'user_id' => 1,
            'plan' => 'old',
            'started_at' => now()->subDays(20),
            'ended_at' => now()->subDays(5),
        ]);

        $current = Subscription::currentRecords()->get();
        expect($current)->toHaveCount(2);
        expect($current->pluck('plan')->toArray())->toContain('basic', 'premium');
    });

    it('returns records with future ended_at', function () {
        Subscription::create([
            'user_id' => 1,
            'plan' => 'future',
            'started_at' => now()->subDays(1),
            'ended_at' => now()->addDays(10),
        ]);

        $current = Subscription::currentRecords()->get();
        expect($current)->toHaveCount(1);
        expect($current->first()->plan)->toBe('future');
    });

    it('excludes records with past ended_at', function () {
        Subscription::create([
            'user_id' => 1,
            'plan' => 'expired',
            'started_at' => now()->subDays(20),
            'ended_at' => now()->subDays(5),
        ]);

        $current = Subscription::currentRecords()->get();
        expect($current)->toHaveCount(0);
    });
});

describe('Scope: archived', function () {
    it('returns only archived records', function () {
        Subscription::create([
            'user_id' => 1,
            'plan' => 'active',
            'started_at' => now()->subDays(10),
            'ended_at' => null,
        ]);

        Subscription::create([
            'user_id' => 1,
            'plan' => 'archived',
            'started_at' => now()->subDays(20),
            'ended_at' => now()->subDays(5),
        ]);

        $archived = Subscription::archived()->get();
        expect($archived)->toHaveCount(1);
        expect($archived->first()->plan)->toBe('archived');
    });

    it('excludes records with null ended_at', function () {
        Subscription::create([
            'user_id' => 1,
            'plan' => 'active',
            'started_at' => now(),
            'ended_at' => null,
        ]);

        $archived = Subscription::archived()->get();
        expect($archived)->toHaveCount(0);
    });

    it('excludes records with future ended_at', function () {
        Subscription::create([
            'user_id' => 1,
            'plan' => 'future',
            'started_at' => now(),
            'ended_at' => now()->addDays(10),
        ]);

        $archived = Subscription::archived()->get();
        expect($archived)->toHaveCount(0);
    });
});

describe('Scope: activeAt', function () {
    it('returns records active at specific date', function () {
        Subscription::create([
            'user_id' => 1,
            'plan' => 'active',
            'started_at' => '2024-01-01 00:00:00',
            'ended_at' => '2024-12-31 23:59:59',
        ]);

        Subscription::create([
            'user_id' => 1,
            'plan' => 'not_started',
            'started_at' => '2024-07-01 00:00:00',
            'ended_at' => null,
        ]);

        $activeAt = Subscription::activeAt('2024-06-15')->get();
        expect($activeAt)->toHaveCount(1);
        expect($activeAt->first()->plan)->toBe('active');
    });

    it('returns records active at current date when no date provided', function () {
        Subscription::create([
            'user_id' => 1,
            'plan' => 'current',
            'started_at' => now()->subDays(10),
            'ended_at' => now()->addDays(10),
        ]);

        $activeAt = Subscription::activeAt()->get();
        expect($activeAt)->toHaveCount(1);
        expect($activeAt->first()->plan)->toBe('current');
    });

    it('handles records with null ended_at', function () {
        Subscription::create([
            'user_id' => 1,
            'plan' => 'ongoing',
            'started_at' => '2024-01-01 00:00:00',
            'ended_at' => null,
        ]);

        $activeAt = Subscription::activeAt('2024-06-15')->get();
        expect($activeAt)->toHaveCount(1);
    });

    it('accepts Carbon instance as parameter', function () {
        Subscription::create([
            'user_id' => 1,
            'plan' => 'test',
            'started_at' => '2024-01-01 00:00:00',
            'ended_at' => '2024-12-31 23:59:59',
        ]);

        $date = Carbon::parse('2024-06-15');
        $activeAt = Subscription::activeAt($date)->get();
        expect($activeAt)->toHaveCount(1);
    });
});

describe('Scope: withoutArchived', function () {
    it('is an alias for currentRecords', function () {
        Subscription::create([
            'user_id' => 1,
            'plan' => 'active',
            'started_at' => now()->subDays(10),
            'ended_at' => null,
        ]);

        Subscription::create([
            'user_id' => 1,
            'plan' => 'archived',
            'started_at' => now()->subDays(20),
            'ended_at' => now()->subDays(5),
        ]);

        $result = Subscription::withoutArchived()->get();
        expect($result)->toHaveCount(1);
        expect($result->first()->plan)->toBe('active');
    });
});

describe('Scope: onlyArchived', function () {
    it('is an alias for archived', function () {
        Subscription::create([
            'user_id' => 1,
            'plan' => 'active',
            'started_at' => now()->subDays(10),
            'ended_at' => null,
        ]);

        Subscription::create([
            'user_id' => 1,
            'plan' => 'archived',
            'started_at' => now()->subDays(20),
            'ended_at' => now()->subDays(5),
        ]);

        $result = Subscription::onlyArchived()->get();
        expect($result)->toHaveCount(1);
        expect($result->first()->plan)->toBe('archived');
    });
});

describe('Static: current', function () {
    it('returns first current record', function () {
        Subscription::create([
            'user_id' => 1,
            'plan' => 'first',
            'started_at' => now()->subDays(10),
            'ended_at' => null,
        ]);

        Subscription::create([
            'user_id' => 2,
            'plan' => 'second',
            'started_at' => now()->subDays(5),
            'ended_at' => null,
        ]);

        $current = Subscription::current();
        expect($current)->toBeInstanceOf(Subscription::class);
        expect($current->plan)->toBe('first');
    });

    it('returns null when no current records exist', function () {
        Subscription::create([
            'user_id' => 1,
            'plan' => 'archived',
            'started_at' => now()->subDays(20),
            'ended_at' => now()->subDays(5),
        ]);

        $current = Subscription::current();
        expect($current)->toBeNull();
    });
});

describe('Static: archive', function () {
    it('returns all archived records', function () {
        Subscription::create([
            'user_id' => 1,
            'plan' => 'active',
            'started_at' => now()->subDays(10),
            'ended_at' => null,
        ]);

        Subscription::create([
            'user_id' => 1,
            'plan' => 'archived1',
            'started_at' => now()->subDays(30),
            'ended_at' => now()->subDays(20),
        ]);

        Subscription::create([
            'user_id' => 1,
            'plan' => 'archived2',
            'started_at' => now()->subDays(15),
            'ended_at' => now()->subDays(5),
        ]);

        $archive = Subscription::archive();
        expect($archive)->toHaveCount(2);
        expect($archive->pluck('plan')->toArray())->toContain('archived1', 'archived2');
    });

    it('returns empty collection when no archived records exist', function () {
        Subscription::create([
            'user_id' => 1,
            'plan' => 'active',
            'started_at' => now()->subDays(10),
            'ended_at' => null,
        ]);

        $archive = Subscription::archive();
        expect($archive)->toHaveCount(0);
    });
});

describe('Method: terminate', function () {
    it('terminates record with current date when no date provided', function () {
        $subscription = Subscription::create([
            'user_id' => 1,
            'plan' => 'basic',
            'started_at' => now()->subDays(10),
            'ended_at' => null,
        ]);

        $result = $subscription->terminate();

        expect($result)->toBeTrue();
        expect($subscription->fresh()->ended_at)->not->toBeNull();
        expect($subscription->fresh()->ended_at->format('Y-m-d H:i:s'))
            ->toBe(now()->format('Y-m-d H:i:s'));
    });

    it('terminates record with specific date', function () {
        $subscription = Subscription::create([
            'user_id' => 1,
            'plan' => 'basic',
            'started_at' => now()->subDays(10),
            'ended_at' => null,
        ]);

        $terminationDate = '2024-12-31 23:59:59';
        $result = $subscription->terminate($terminationDate);

        expect($result)->toBeTrue();
        expect($subscription->fresh()->ended_at->format('Y-m-d H:i:s'))
            ->toBe('2024-12-31 23:59:59');
    });

    it('accepts Carbon instance as parameter', function () {
        $subscription = Subscription::create([
            'user_id' => 1,
            'plan' => 'basic',
            'started_at' => now()->subDays(10),
            'ended_at' => null,
        ]);

        $terminationDate = Carbon::parse('2024-12-31 23:59:59');
        $result = $subscription->terminate($terminationDate);

        expect($result)->toBeTrue();
        expect($subscription->fresh()->ended_at->format('Y-m-d H:i:s'))
            ->toBe('2024-12-31 23:59:59');
    });

    it('returns false when record already terminated', function () {
        $subscription = Subscription::create([
            'user_id' => 1,
            'plan' => 'basic',
            'started_at' => now()->subDays(20),
            'ended_at' => now()->subDays(5),
        ]);

        $result = $subscription->terminate();

        expect($result)->toBeFalse();
        expect($subscription->fresh()->ended_at->format('Y-m-d H:i:s'))
            ->toBe(now()->subDays(5)->format('Y-m-d H:i:s'));
    });

    it('works with custom field names', function () {
        $position = Position::create([
            'employee_id' => 1,
            'title' => 'Developer',
            'salary' => 50000,
            'effective_from' => now()->subDays(10),
            'effective_until' => null,
        ]);

        $result = $position->terminate();

        expect($result)->toBeTrue();
        expect($position->fresh()->effective_until)->not->toBeNull();
    });
});

describe('Method: terminateAndCreate', function () {
    it('terminates current record and creates new one', function () {
        $subscription = Subscription::create([
            'user_id' => 1,
            'plan' => 'basic',
            'started_at' => now()->subDays(10),
            'ended_at' => null,
        ]);

        $newSubscription = $subscription->terminateAndCreate([
            'user_id' => 1,
            'plan' => 'premium',
        ]);

        expect($newSubscription)->toBeInstanceOf(Subscription::class);
        expect($newSubscription->plan)->toBe('premium');
        expect($newSubscription->started_at->format('Y-m-d H:i:s'))
            ->toBe(now()->format('Y-m-d H:i:s'));

        expect($subscription->fresh()->ended_at->format('Y-m-d H:i:s'))
            ->toBe(now()->format('Y-m-d H:i:s'));
    });

    it('uses custom termination date', function () {
        $subscription = Subscription::create([
            'user_id' => 1,
            'plan' => 'basic',
            'started_at' => now()->subDays(10),
            'ended_at' => null,
        ]);

        $terminationDate = '2024-07-01 00:00:00';
        $newSubscription = $subscription->terminateAndCreate([
            'user_id' => 1,
            'plan' => 'premium',
        ], $terminationDate);

        expect($subscription->fresh()->ended_at->format('Y-m-d H:i:s'))
            ->toBe('2024-07-01 00:00:00');
        expect($newSubscription->started_at->format('Y-m-d H:i:s'))
            ->toBe('2024-07-01 00:00:00');
    });

    it('accepts Carbon instance for termination date', function () {
        $subscription = Subscription::create([
            'user_id' => 1,
            'plan' => 'basic',
            'started_at' => now()->subDays(10),
            'ended_at' => null,
        ]);

        $terminationDate = Carbon::parse('2024-07-01 00:00:00');
        $newSubscription = $subscription->terminateAndCreate([
            'user_id' => 1,
            'plan' => 'premium',
        ], $terminationDate);

        expect($newSubscription->started_at->format('Y-m-d H:i:s'))
            ->toBe('2024-07-01 00:00:00');
    });

    it('allows overriding starting field in new record', function () {
        $subscription = Subscription::create([
            'user_id' => 1,
            'plan' => 'basic',
            'started_at' => now()->subDays(10),
            'ended_at' => null,
        ]);

        $customStart = '2024-08-01 00:00:00';
        $newSubscription = $subscription->terminateAndCreate([
            'user_id' => 1,
            'plan' => 'premium',
            'started_at' => $customStart,
        ]);

        expect($newSubscription->started_at->format('Y-m-d H:i:s'))
            ->toBe('2024-08-01 00:00:00');
    });
});

describe('Method: isActive', function () {
    it('returns true when ended_at is null', function () {
        $subscription = Subscription::create([
            'user_id' => 1,
            'plan' => 'basic',
            'started_at' => now()->subDays(10),
            'ended_at' => null,
        ]);

        expect($subscription->isActive())->toBeTrue();
    });

    it('returns true when ended_at is in future', function () {
        $subscription = Subscription::create([
            'user_id' => 1,
            'plan' => 'basic',
            'started_at' => now()->subDays(10),
            'ended_at' => now()->addDays(10),
        ]);

        expect($subscription->isActive())->toBeTrue();
    });

    it('returns false when ended_at is in past', function () {
        $subscription = Subscription::create([
            'user_id' => 1,
            'plan' => 'basic',
            'started_at' => now()->subDays(20),
            'ended_at' => now()->subDays(5),
        ]);

        expect($subscription->isActive())->toBeFalse();
    });
});

describe('Method: isArchived', function () {
    it('returns false when record is active', function () {
        $subscription = Subscription::create([
            'user_id' => 1,
            'plan' => 'basic',
            'started_at' => now()->subDays(10),
            'ended_at' => null,
        ]);

        expect($subscription->isArchived())->toBeFalse();
    });

    it('returns true when record is terminated', function () {
        $subscription = Subscription::create([
            'user_id' => 1,
            'plan' => 'basic',
            'started_at' => now()->subDays(20),
            'ended_at' => now()->subDays(5),
        ]);

        expect($subscription->isArchived())->toBeTrue();
    });
});

describe('Method: wasActiveAt', function () {
    it('returns true when record was active at given date', function () {
        $subscription = Subscription::create([
            'user_id' => 1,
            'plan' => 'basic',
            'started_at' => '2024-01-01 00:00:00',
            'ended_at' => '2024-12-31 23:59:59',
        ]);

        expect($subscription->wasActiveAt('2024-06-15'))->toBeTrue();
    });

    it('returns false when record was not started at given date', function () {
        $subscription = Subscription::create([
            'user_id' => 1,
            'plan' => 'basic',
            'started_at' => '2024-07-01 00:00:00',
            'ended_at' => null,
        ]);

        expect($subscription->wasActiveAt('2024-06-15'))->toBeFalse();
    });

    it('returns false when record was already ended at given date', function () {
        $subscription = Subscription::create([
            'user_id' => 1,
            'plan' => 'basic',
            'started_at' => '2024-01-01 00:00:00',
            'ended_at' => '2024-05-31 23:59:59',
        ]);

        expect($subscription->wasActiveAt('2024-06-15'))->toBeFalse();
    });

    it('handles null ended_at', function () {
        $subscription = Subscription::create([
            'user_id' => 1,
            'plan' => 'basic',
            'started_at' => '2024-01-01 00:00:00',
            'ended_at' => null,
        ]);

        expect($subscription->wasActiveAt('2024-06-15'))->toBeTrue();
    });

    it('uses current date when no date provided', function () {
        $subscription = Subscription::create([
            'user_id' => 1,
            'plan' => 'basic',
            'started_at' => now()->subDays(10),
            'ended_at' => now()->addDays(10),
        ]);

        expect($subscription->wasActiveAt())->toBeTrue();
    });

    it('accepts Carbon instance as parameter', function () {
        $subscription = Subscription::create([
            'user_id' => 1,
            'plan' => 'basic',
            'started_at' => '2024-01-01 00:00:00',
            'ended_at' => '2024-12-31 23:59:59',
        ]);

        $date = Carbon::parse('2024-06-15');
        expect($subscription->wasActiveAt($date))->toBeTrue();
    });
});

describe('Custom Field Names', function () {
    it('works with custom field names throughout', function () {
        $position = Position::create([
            'employee_id' => 1,
            'title' => 'Junior Developer',
            'salary' => 50000,
            'effective_from' => now()->subDays(10),
            'effective_until' => null,
        ]);

        expect($position->isActive())->toBeTrue();

        $position->terminate();
        expect($position->fresh()->isArchived())->toBeTrue();
    });

    it('uses custom fields in scopes', function () {
        Position::create([
            'employee_id' => 1,
            'title' => 'Active',
            'salary' => 50000,
            'effective_from' => now()->subDays(10),
            'effective_until' => null,
        ]);

        Position::create([
            'employee_id' => 1,
            'title' => 'Archived',
            'salary' => 45000,
            'effective_from' => now()->subDays(30),
            'effective_until' => now()->subDays(15),
        ]);

        $current = Position::currentRecords()->get();
        expect($current)->toHaveCount(1);
        expect($current->first()->title)->toBe('Active');

        $archived = Position::archived()->get();
        expect($archived)->toHaveCount(1);
        expect($archived->first()->title)->toBe('Archived');
    });
});
