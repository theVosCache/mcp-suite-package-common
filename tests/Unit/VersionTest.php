<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use TheVosCache\McpSuite\Common\Version\BuildNumber;
use TheVosCache\McpSuite\Common\Version\Version;

it('reads a semantic version with a pre-release and a build number', function () {
    $version = Version::parse('v0.4.1-dev+2026.12.16.3');

    expect($version->core())->toBe('0.4.1')
        ->and($version->preRelease)->toBe('dev')
        ->and($version->build)->toBe('2026.12.16.3')
        ->and((string) $version)->toBe('0.4.1-dev+2026.12.16.3')
        ->and($version->isRelease())->toBeFalse()
        ->and(Version::parse('0.4.0+2026.12.16.1')->isRelease())->toBeTrue();
});

it('refuses what is not a semantic version', function (string $text) {
    expect(Version::tryParse($text))->toBeNull()
        ->and(fn () => Version::parse($text))->toThrow(InvalidArgumentException::class);
})->with(['', '1.2', '2026.12.14.3', 'unreleased', '1.2.3+', '01.2.3']);

it('compares by semver precedence and ignores the build number', function (string $lower, string $higher) {
    expect(Version::parse($lower)->isNewerThan(Version::parse($higher)))->toBeFalse()
        ->and(Version::parse($higher)->isNewerThan(Version::parse($lower)))->toBeTrue();
})->with([
    ['0.4.0+2026.12.16.1', '0.4.1-dev+2026.12.16.3'],
    ['0.4.1-dev+2026.12.16.3', '0.4.1+2026.12.17.1'],
    ['0.4.1-dev+2026.12.16.9', '0.4.1'],
    ['1.0.0-alpha', '1.0.0-alpha.1'],
    ['1.0.0-alpha.1', '1.0.0-alpha.beta'],
    ['1.0.0-beta.2', '1.0.0-beta.11'],
    ['1.0.0-rc.1', '1.0.0'],
    ['0.9.9', '0.10.0'],
]);

it('treats two builds of one version as the same version', function () {
    $a = Version::parse('0.4.0+2026.12.16.1');
    $b = Version::parse('0.4.0+2026.12.17.2');

    expect($a->isNewerThan($b))->toBeFalse()
        ->and($b->isNewerThan($a))->toBeFalse()
        ->and($a->sameVersionAs($b))->toBeTrue();
});

it('shows the version and the build number apart', function () {
    expect(Version::parse('0.4.0+2026.12.16.3')->display())->toBe('0.4.0 (build 2026.12.16.3)')
        ->and(Version::parse('0.4.0')->display())->toBe('0.4.0');
});

it('gives the next patch as a dev version', function () {
    expect((string) Version::parse('0.4.0+2026.12.16.1')->nextDev())->toBe('0.4.1-dev')
        ->and((string) Version::parse('0.4.0')->withBuild('2026.12.16.2'))->toBe('0.4.0+2026.12.16.2');
});

it('numbers builds by the date rule', function () {
    $today = Carbon::parse('2026-12-16 10:00');

    expect(BuildNumber::next(null, $today))->toBe('2026.12.16.1')
        ->and(BuildNumber::next('2026.12.16.1', $today))->toBe('2026.12.16.2')
        ->and(BuildNumber::next('2026.12.16.9', $today))->toBe('2026.12.16.10')
        ->and(BuildNumber::next('2026.12.15.4', $today))->toBe('2026.12.16.1')
        ->and(BuildNumber::next('garbage', $today))->toBe('2026.12.16.1');
});
