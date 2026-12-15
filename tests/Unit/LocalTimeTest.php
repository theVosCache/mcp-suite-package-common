<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use TheVosCache\McpSuite\Common\Time\LocalTime;

afterEach(fn () => LocalTime::reset());

it('takes the zone from the .env setting first', function () {
    expect(LocalTime::detect('Asia/Tokyo', 'Europe/Amsterdam', '/var/db/timezone/zoneinfo/America/New_York'))->toBe('Asia/Tokyo');
});

it('falls back to TZ, then /etc/localtime, then UTC', function () {
    expect(LocalTime::detect(null, ':Europe/Amsterdam', null))->toBe('Europe/Amsterdam')
        ->and(LocalTime::detect('', null, '/var/db/timezone/zoneinfo/America/New_York'))->toBe('America/New_York')
        ->and(LocalTime::detect(null, null, null))->toBe('UTC');
});

it('skips a zone it does not know and says so', function () {
    expect(LocalTime::detect('Mars/Olympus', 'Europe/Amsterdam', null))->toBe('Europe/Amsterdam')
        ->and(LocalTime::problem('Mars/Olympus'))->toContain('Mars/Olympus')
        ->and(LocalTime::problem('Europe/Amsterdam'))->toBeNull()
        ->and(LocalTime::problem(null))->toBeNull();
});

it('shows a UTC moment as clock time in the configured zone', function () {
    LocalTime::configure('Europe/Amsterdam');
    $moment = Carbon::parse('2026-12-16T09:30:00Z');

    expect(LocalTime::format($moment, 'H:i'))->toBe('10:30')
        ->and(LocalTime::iso($moment))->toBe('2026-12-16T10:30:00+01:00')
        ->and($moment->getTimezone()->getName())->toBe('Z');
});

it('uses the configured zone over TZ', function () {
    putenv('TZ=America/New_York');
    LocalTime::configure('Asia/Tokyo');

    expect(LocalTime::zone()->getName())->toBe('Asia/Tokyo');

    putenv('TZ');
});

it('lets a test pick the zone', function () {
    LocalTime::use('America/New_York');

    expect(LocalTime::format(Carbon::parse('2026-07-01T12:00:00Z'), 'H:i'))->toBe('08:00');
});
