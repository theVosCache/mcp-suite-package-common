<?php

declare(strict_types=1);

use TheVosCache\McpSuite\Common\Version\BuildPlanner;

it('builds a release on a clean checkout of a version tag', function (string $tag, string $version) {
    expect((string) BuildPlanner::version($tag, $tag, true))->toBe($version);
})->with([
    ['0.4.0', '0.4.0'],
    ['v0.4.0', '0.4.0'],
    ['0.5.0-beta.1', '0.5.0-beta.1'],
    ['0.4.0+2026.12.16.1', '0.4.0'],
]);

it('builds the next patch as dev between releases', function (string $latest) {
    expect((string) BuildPlanner::version($latest, null, true))->toBe('0.4.1-dev');
})->with(['0.4.0', '0.4.0+2026.12.16.1']);

it('builds dev when the tag is checked out but there are changes', function () {
    expect((string) BuildPlanner::version('0.4.0', '0.4.0', false))->toBe('0.4.1-dev');
});

it('starts at 0.0.1-dev without any tag, and skips tags that are not versions', function () {
    expect((string) BuildPlanner::version(null, null, true))->toBe('0.0.1-dev')
        ->and((string) BuildPlanner::version('nightly', 'nightly', true))->toBe('0.0.1-dev');
});
