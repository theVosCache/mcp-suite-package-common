<?php

declare(strict_types=1);

use Tests\Support\FakeHttpGet;
use TheVosCache\McpSuite\Common\Tool;
use TheVosCache\McpSuite\Common\Update\GithubReleaseStrategy;
use TheVosCache\McpSuite\Common\Update\SelfUpdater;
use TheVosCache\McpSuite\Common\Update\SudoInstaller;
use TheVosCache\McpSuite\Common\Update\TerminalSudoInstaller;
use TheVosCache\McpSuite\Common\Update\UpdateStatus;

const LATEST = 'https://api.github.com/repos/theVosCache/demo/releases/latest';

function demoTool(): Tool
{
    return new Tool('demo', displayName: 'Demo', repository: 'theVosCache/demo', asset: 'demo');
}

/**
 * @return array{0: SelfUpdater, 1: FakeHttpGet, 2: list<string>}
 */
function updater(?SudoInstaller $sudo = null): array
{
    $http = new FakeHttpGet;
    $lines = [];
    $updater = new SelfUpdater(demoTool(), new GithubReleaseStrategy(demoTool(), $http), $sudo);

    return [$updater, $http, &$lines];
}

it('replaces the PHAR with a newer release and runs the hook after the swap', function () {
    $folder = temporaryFolder();
    $current = makePhar($folder.'/demo.phar', 'old');
    chmod($current, 0755);
    $new = file_get_contents(makePhar($folder.'/new.phar', 'new'));
    [$updater, $http] = updater();
    $http->respond(LATEST, githubRelease('v0.5.0', 'demo', $new));
    $http->respond('https://github.com/download/v0.5.0/demo', $new);
    $hookRan = false;

    $result = $updater->run($current, '0.4.0+2026.12.10.1', function () use (&$hookRan) {
        $hookRan = true;
    });

    expect($result->status)->toBe(UpdateStatus::Updated)
        ->and($result->from)->toBe('0.4.0+2026.12.10.1')
        ->and($result->to)->toBe('0.5.0')
        ->and(runPhar($current))->toBe('new')
        ->and($hookRan)->toBeTrue()
        ->and(fileperms($current) & 0777)->toBe(0755);
});

it('takes a release over a dev build of the same version, with or without a build number', function (string $local) {
    $folder = temporaryFolder();
    $current = makePhar($folder.'/demo.phar', 'old');
    $new = file_get_contents(makePhar($folder.'/new.phar', 'new'));
    [$updater, $http] = updater();
    $http->respond(LATEST, githubRelease('0.4.1', 'demo', $new));
    $http->respond('https://github.com/download/0.4.1/demo', $new);

    expect($updater->run($current, $local)->status)->toBe(UpdateStatus::Updated);
})->with(['0.4.1-dev', '0.4.1-dev+2026.12.16.3', '0.4.0+2026.12.16.3']);

it('changes nothing when the release is the same, older, or missing', function (string $local, ?string $tag, UpdateStatus $status) {
    $current = makePhar(temporaryFolder().'/demo.phar', 'old');
    [$updater, $http] = updater();
    if ($tag !== null) {
        $http->respond(LATEST, githubRelease($tag, 'demo', 'whatever'));
    }

    $result = $updater->run($current, $local);

    expect($result->status)->toBe($status)
        ->and(runPhar($current))->toBe('old')
        ->and($result->message)->not->toBe('');
})->with([
    'same version, other build' => ['0.4.0+2026.12.16.2', '0.4.0', UpdateStatus::UpToDate],
    'same version' => ['0.4.0', '0.4.0', UpdateStatus::UpToDate],
    'dev build after the release' => ['0.4.1-dev', '0.4.0', UpdateStatus::LocalNewer],
    'older release' => ['0.5.0+2026.12.16.1', '0.4.0', UpdateStatus::LocalNewer],
    'a date build of before' => ['2026.12.14.3', '0.4.0', UpdateStatus::LocalNewer],
    'no release yet' => ['0.4.0', null, UpdateStatus::NoRelease],
]);

it('refuses a download without a digest, or with a wrong one, and keeps the PHAR', function (bool $withDigest, string $served, string $says) {
    $folder = temporaryFolder();
    $current = makePhar($folder.'/demo.phar', 'old');
    $new = file_get_contents(makePhar($folder.'/new.phar', 'new'));
    [$updater, $http] = updater();
    $http->respond(LATEST, githubRelease('0.5.0', 'demo', $new, $withDigest));
    $http->respond('https://github.com/download/0.5.0/demo', $served === 'new' ? $new : 'tampered');

    $result = $updater->run($current, '0.4.0');

    expect($result->status)->toBe(UpdateStatus::Failed)
        ->and($result->message)->toContain($says)
        ->and(runPhar($current))->toBe('old');
})->with([
    'no digest' => [false, 'new', 'no SHA-256 digest'],
    'wrong file' => [true, 'tampered', 'does not match'],
]);

it('says plainly when the release has no file for this tool', function () {
    $current = makePhar(temporaryFolder().'/demo.phar', 'old');
    [$updater, $http] = updater();
    $http->respond(LATEST, githubRelease('0.5.0', 'demo', null));

    $result = $updater->run($current, '0.4.0');

    expect($result->status)->toBe(UpdateStatus::Failed)
        ->and($result->message)->toContain("no file 'demo'");
});

it('updates a copy and lets sudo put it in place when the folder is not writable', function () {
    $folder = temporaryFolder();
    $locked = $folder.'/bin';
    mkdir($locked);
    $current = makePhar($locked.'/demo.phar', 'old');
    chmod($locked, 0555);
    $new = file_get_contents(makePhar($folder.'/new.phar', 'new'));
    $sudo = new class implements SudoInstaller
    {
        /** @var list<array{string, string}> */
        public array $calls = [];

        public function install(string $new, string $target): bool
        {
            $this->calls[] = [$new, $target];
            chmod(dirname($target), 0755);
            copy($new, $target);

            return true;
        }
    };
    [$updater, $http] = updater($sudo);
    $http->respond(LATEST, githubRelease('0.5.0', 'demo', $new));
    $http->respond('https://github.com/download/0.5.0/demo', $new);

    $result = $updater->run($current, '0.4.0');

    expect($result->status)->toBe(UpdateStatus::Updated)
        ->and($sudo->calls)->toHaveCount(1)
        ->and($sudo->calls[0][1])->toBe(realpath($current))
        ->and(runPhar($current))->toBe('new')
        ->and(file_exists($sudo->calls[0][0]))->toBeFalse();
});

it('builds the sudo command with the old PHAR kept next to it', function () {
    $command = (new TerminalSudoInstaller)->command('/tmp/x/new.phar', '/usr/local/bin/demo');

    expect($command[0])->toBe('sudo')
        ->and($command)->toContain('/usr/local/bin/demo', '/usr/local/bin/demo-old.phar', '/tmp/x/new.phar');
});

it('leaves a tool that Homebrew installed alone, also when it is started through a link', function (string $path) {
    $prefix = caskPrefix();
    [$updater, $http] = updater();
    $http->respond(LATEST, githubRelease('9.0.0', 'demo', 'new'));

    $result = $updater->run("{$prefix}/{$path}", '1.0.0');

    expect($result->status)->toBe(UpdateStatus::Failed)
        ->and($result->message)->toBe('Installed with Homebrew. Update with: brew upgrade --cask demo')
        ->and(file_get_contents("{$prefix}/Caskroom/demo/1.0.0/demo"))->toBe('the tool')
        ->and($http->asked)->toBe([]);
})->with(['Caskroom/demo/1.0.0/demo', 'bin/demo']);
