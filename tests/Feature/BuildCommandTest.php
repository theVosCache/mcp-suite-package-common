<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use TheVosCache\McpSuite\Common\Time\LocalTime;
use TheVosCache\McpSuite\Common\Tool;
use TheVosCache\McpSuite\Common\Version\BuildRunner;
use TheVosCache\McpSuite\Common\Version\GitDescribe;
use TheVosCache\McpSuite\Common\Version\Version;

beforeEach(function () {
    useTool(new Tool('demo'));
    $this->builds = temporaryFolder().'/builds';
    app()->instance('mcp-suite-common.builds_path', $this->builds);
    Carbon::setTestNow('2026-12-16 10:00');

    $this->git = new class implements GitDescribe
    {
        public ?string $latest = '0.4.0';

        public ?string $exact = null;

        public bool $clean = true;

        public function latestTag(): ?string
        {
            return $this->latest;
        }

        public function exactTag(): ?string
        {
            return $this->exact;
        }

        public function isClean(): bool
        {
            return $this->clean;
        }
    };
    $this->runner = new class implements BuildRunner
    {
        /** @var list<string> */
        public array $built = [];

        public int $exitCode = 0;

        public function build(Version $version): int
        {
            $this->built[] = (string) $version;

            return $this->exitCode;
        }
    };
    app()->instance(GitDescribe::class, $this->git);
    app()->instance(BuildRunner::class, $this->runner);
});

afterEach(fn () => Carbon::setTestNow());

it('builds the next dev version with today\'s first build number', function () {
    $this->artisan('build')
        ->expectsOutputToContain('Built demo 0.4.1-dev (build 2026.12.16.1)')
        ->assertSuccessful();

    expect($this->runner->built)->toBe(['0.4.1-dev+2026.12.16.1'])
        ->and(trim(file_get_contents($this->builds.'/.build-number')))->toBe('2026.12.16.1');
});

it('raises the number for a second build on the same day', function () {
    $this->artisan('build')->assertSuccessful();
    $this->artisan('build')->assertSuccessful();

    expect($this->runner->built)->toBe(['0.4.1-dev+2026.12.16.1', '0.4.1-dev+2026.12.16.2']);
});

it('builds a release on a clean checkout of a version tag', function () {
    $this->git->exact = '0.4.0';

    $this->artisan('build')->assertSuccessful();

    expect($this->runner->built)->toBe(['0.4.0+2026.12.16.1']);
});

it('keeps the build number when the build failed', function () {
    $this->runner->exitCode = 1;

    $this->artisan('build')->assertFailed();

    expect(file_exists($this->builds.'/.build-number'))->toBeFalse();
});

it('numbers a build by the local date, not the UTC date', function () {
    LocalTime::use('Europe/Amsterdam');
    Carbon::setTestNow(Carbon::parse('2026-12-15 23:30:00', 'UTC'));

    $this->artisan('build')->assertSuccessful();

    expect($this->runner->built)->toBe(['0.4.1-dev+2026.12.16.1']);
    LocalTime::reset();
});
