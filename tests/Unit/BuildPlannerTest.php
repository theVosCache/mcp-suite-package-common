<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use TheVosCache\McpSuite\Common\Version\BuildPlanner;

beforeEach(fn () => $this->today = Carbon::parse('2026-12-16 10:00'));

it('builds a release on a clean checkout of a version tag', function () {
    expect((string) BuildPlanner::version('v0.4.0', 'v0.4.0', true, '2026.12.16.1', $this->today))->toBe('0.4.0+2026.12.16.2');
});

it('builds the next patch as dev between releases', function () {
    expect((string) BuildPlanner::version('0.4.0', null, true, null, $this->today))->toBe('0.4.1-dev+2026.12.16.1');
});

it('builds dev when the tag is checked out but there are changes', function () {
    expect((string) BuildPlanner::version('0.4.0', '0.4.0', false, null, $this->today))->toBe('0.4.1-dev+2026.12.16.1');
});

it('starts at 0.0.1-dev without any tag, and skips tags that are not versions', function () {
    expect((string) BuildPlanner::version(null, null, true, '2026.12.15.7', $this->today))->toBe('0.0.1-dev+2026.12.16.1')
        ->and((string) BuildPlanner::version('nightly', 'nightly', true, null, $this->today))->toBe('0.0.1-dev+2026.12.16.1');
});
