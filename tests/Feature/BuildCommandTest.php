<?php

declare(strict_types=1);

use TheVosCache\McpSuite\Common\Tool;
use TheVosCache\McpSuite\Common\Version\BuildRunner;
use TheVosCache\McpSuite\Common\Version\GitDescribe;
use TheVosCache\McpSuite\Common\Version\Version;

beforeEach(function () {
    useTool(new Tool('demo'));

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

it('builds the next patch as dev between releases', function () {
    $this->artisan('build')
        ->expectsOutputToContain('Built demo 0.4.1-dev.')
        ->assertSuccessful();

    expect($this->runner->built)->toBe(['0.4.1-dev']);
});

it('builds a release on a clean checkout of a version tag', function () {
    $this->git->exact = '0.4.0';

    $this->artisan('build')
        ->expectsOutputToContain('Built demo 0.4.0.')
        ->assertSuccessful();

    expect($this->runner->built)->toBe(['0.4.0']);
});

it('builds dev on a version tag with changes', function () {
    $this->git->exact = '0.4.0';
    $this->git->clean = false;

    $this->artisan('build')->assertSuccessful();

    expect($this->runner->built)->toBe(['0.4.1-dev']);
});

it('leaves the build number file of an older version alone', function () {
    $base = temporaryFolder();
    mkdir($base.'/builds');
    file_put_contents($base.'/builds/.build-number', "2026.12.16.3\n");
    app()->setBasePath($base);

    $this->artisan('build')->assertSuccessful();

    expect($this->runner->built)->toBe(['0.4.1-dev'])
        ->and(file_get_contents($base.'/builds/.build-number'))->toBe("2026.12.16.3\n");
});

it('fails when the build failed', function () {
    $this->runner->exitCode = 1;

    $this->artisan('build')
        ->expectsOutputToContain('The build failed (exit code 1).')
        ->assertFailed();
});
