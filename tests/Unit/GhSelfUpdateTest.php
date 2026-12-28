<?php

declare(strict_types=1);

use Tests\Support\FakeGh;
use Tests\Support\FakeHttpGet;
use TheVosCache\McpSuite\Common\Tool;
use TheVosCache\McpSuite\Common\Update\GhCli;
use TheVosCache\McpSuite\Common\Update\GhHttpGet;
use TheVosCache\McpSuite\Common\Update\GhLogin;
use TheVosCache\McpSuite\Common\Update\GithubReleaseStrategy;
use TheVosCache\McpSuite\Common\Update\HttpGet;
use TheVosCache\McpSuite\Common\Update\SelfUpdater;
use TheVosCache\McpSuite\Common\Update\UpdateResult;
use TheVosCache\McpSuite\Common\Update\UpdateStatus;

const GH_LATEST = 'https://api.github.com/repos/theVosCache/demo/releases/latest';
const GH_ASSET = 'https://api.github.com/repos/theVosCache/demo/releases/assets/7';
const GH_BROWSER = 'https://github.com/download/0.5.0/demo';
const GH_LIMIT = "GitHub's limit for requests without a login is reached until 14:30.";
const GH_TOKEN_CALL = 'auth token --hostname github.com';
const GH_LOOKUP_CALL = 'api --header Accept: application/vnd.github+json '.GH_LATEST;
const GH_DOWNLOAD_CALL = 'api --header Accept: application/octet-stream '.GH_ASSET;

/** What the user's shell may have set, and gh must not see. */
const GH_FROM_THE_SHELL = ['GH_TOKEN', 'GITHUB_TOKEN', 'GH_HOST', 'GH_DEBUG', 'DEBUG', 'GH_FORCE_TTY', 'CLICOLOR_FORCE'];

/** GitHub without a login, with the limit used up. */
function limitReached(): HttpGet
{
    return new class implements HttpGet
    {
        public function get(string $url, bool $json = false): string
        {
            throw new RuntimeException(GH_LIMIT);
        }
    };
}

beforeEach(function () {
    $folder = temporaryFolder();
    $this->phar = makePhar($folder.'/demo.phar', 'old');
    $this->new = (string) file_get_contents(makePhar($folder.'/new.phar', 'new'));
    $release = json_decode(githubRelease('0.5.0', 'demo', $this->new), true);
    $release['assets'][0]['url'] = GH_ASSET;
    $this->release = (string) json_encode($release);

    // GitHub without a login, for a public repository.
    $this->http = new FakeHttpGet([GH_LATEST => $this->release, GH_BROWSER => $this->new]);
    $this->update = function (?HttpGet $http = null, float $seconds = 30.0): UpdateResult {
        $tool = new Tool('demo', displayName: 'Demo', repository: 'theVosCache/demo', asset: 'demo');
        $gh = new GhHttpGet($http ?? $this->http, new GhCli($seconds), 'theVosCache', $seconds, $seconds);

        return (new SelfUpdater($tool, new GithubReleaseStrategy($tool, $gh)))->run($this->phar, '0.4.0');
    };
    $this->gh = null;
});

afterEach(function () {
    $this->gh?->restore();
    foreach (GH_FROM_THE_SHELL as $name) {
        putenv($name);
        unset($_SERVER[$name]);
    }
});

it('updates through gh with the login of the repository\'s owner', function () {
    $this->gh = (new FakeGh)->loggedIn('theVosCache', 'owner-token')->loggedIn(null, 'other-token')->answers($this->release, $this->new);

    $result = ($this->update)(limitReached());

    expect($result->status)->toBe(UpdateStatus::Updated)
        ->and($result->message)->toBe('Updated Demo from 0.4.0 to 0.5.0.')
        ->and(runPhar($this->phar))->toBe('new')
        ->and($this->gh->calls())->toBe([GH_TOKEN_CALL.' --user theVosCache', GH_LOOKUP_CALL, GH_DOWNLOAD_CALL])
        ->and($this->gh->environment('api')['GH_TOKEN'])->toBe('owner-token');
});

it('uses the active login when gh has none for the owner', function () {
    $this->gh = (new FakeGh)->loggedIn(null, 'other-token')->answers($this->release, $this->new);

    expect(($this->update)(limitReached())->status)->toBe(UpdateStatus::Updated)
        ->and($this->gh->calls())->toBe([GH_TOKEN_CALL.' --user theVosCache', GH_TOKEN_CALL, GH_LOOKUP_CALL, GH_DOWNLOAD_CALL])
        ->and($this->gh->environment('api')['GH_TOKEN'])->toBe('other-token');
});

it('updates a private repository, which GitHub does not show without a login', function () {
    $this->gh = (new FakeGh)->loggedIn('theVosCache', 'owner-token')->answers($this->release, $this->new);

    expect(($this->update)(new FakeHttpGet)->status)->toBe(UpdateStatus::Updated)
        ->and(runPhar($this->phar))->toBe('new');
});

it('goes without gh when it is not installed or has no login', function (bool $installed, int $calls) {
    $this->gh = new FakeGh($installed);

    expect(($this->update)()->status)->toBe(UpdateStatus::Updated)
        ->and(runPhar($this->phar))->toBe('new')
        ->and($this->http->asked)->toBe([GH_LATEST, GH_BROWSER])
        ->and($this->gh->calls())->toHaveCount($calls);
})->with(['not installed' => [false, 0], 'no login' => [true, 2]]);

it('gives the message of the way without gh as it is when gh has no login', function () {
    $this->gh = new FakeGh;

    expect(($this->update)(limitReached())->message)->toBe('Demo was not updated: '.GH_LIMIT);
});

it('goes on without gh when the lookup through it fails, and does not try gh again', function (string $how) {
    $this->gh = (new FakeGh)->loggedIn('theVosCache', 'owner-token')->answers($how === 'no JSON' ? 'A new gh is out!' : $this->release, $this->new);
    match ($how) {
        'error' => $this->gh->fails('release', 'gh: Bad credentials (HTTP 401)'),
        'timeout' => $this->gh->hangs('release'),
        'no JSON' => null,
    };

    expect(($this->update)(seconds: $how === 'timeout' ? 1.0 : 30.0)->status)->toBe(UpdateStatus::Updated)
        ->and($this->http->asked)->toBe([GH_LATEST, GH_BROWSER])
        ->and($this->gh->calls())->toBe([GH_TOKEN_CALL.' --user theVosCache', GH_LOOKUP_CALL]);
})->with(['error', 'timeout', 'no JSON']);

it('takes the browser address when the download through gh fails', function (string $how) {
    $this->gh = (new FakeGh)->loggedIn('theVosCache', 'owner-token')->answers($this->release, $this->new);
    $how === 'error' ? $this->gh->fails('file', 'gh: Server Error (HTTP 502)') : $this->gh->hangs('file');

    expect(($this->update)(seconds: $how === 'timeout' ? 1.0 : 30.0)->status)->toBe(UpdateStatus::Updated)
        ->and(runPhar($this->phar))->toBe('new')
        ->and($this->http->asked)->toBe([GH_BROWSER]);
})->with(['error', 'timeout']);

it('goes on without gh when it does not answer about its login', function () {
    $this->gh = (new FakeGh)->hangs('token-active');

    expect(($this->update)(seconds: 1.0)->status)->toBe(UpdateStatus::Updated)
        ->and(($this->update)(limitReached(), 1.0)->message)->toBe('Demo was not updated: '.GH_LIMIT.' With the gh CLI it failed too: gh did not answer within 1 seconds.');
});

it('gives both reasons when both ways fail', function (string $what, string $account, HttpGet $http, string $reason) {
    $this->gh = (new FakeGh)->loggedIn($account === 'owner' ? 'theVosCache' : null, 'the-token')->answers($this->release, $this->new)->fails($what, "gh: Forbidden (HTTP 403)\e[31m");
    $login = $account === 'owner' ? "gh's login for theVosCache" : "gh's active login";

    $result = ($this->update)($http);

    expect($result->status)->toBe(UpdateStatus::Failed)
        ->and($result->message)->toStartWith("Demo was not updated: {$reason} With {$login} it failed too: gh: Forbidden (HTTP 403)")
        ->and($result->message)->not->toContain("\e")
        ->and(runPhar($this->phar))->toBe('old');
})->with([
    'lookup, limit reached' => ['release', 'owner', fn () => limitReached(), GH_LIMIT],
    'lookup, private repository' => ['release', 'active', fn () => new FakeHttpGet, 'GitHub shows nothing at '.GH_LATEST.' without a login.'],
    'download, private repository' => ['file', 'owner', fn () => new FakeHttpGet, 'Could not reach '.GH_BROWSER.'.'],
]);

it('says there is no release, and what a private one needs, when neither way finds one', function (bool $login) {
    $this->gh = new FakeGh;
    if ($login) {
        $this->gh->loggedIn('theVosCache', 'owner-token')->fails('release', 'gh: Not Found (HTTP 404)');
    }

    $result = ($this->update)(new FakeHttpGet);

    expect($result->status)->toBe(UpdateStatus::NoRelease)
        ->and($result->message)->toStartWith('There is no Demo release yet.')
        ->and($result->message)->toContain('gh auth login');
})->with(['with a login' => true, 'without' => false]);

it('keeps the PHAR when the file from gh does not match the digest', function () {
    $this->gh = (new FakeGh)->loggedIn('theVosCache', 'owner-token')->answers($this->release, substr($this->new, 0, -10));

    $result = ($this->update)();

    expect($result->status)->toBe(UpdateStatus::Failed)
        ->and($result->message)->toContain('does not match the SHA-256 digest')
        ->and(runPhar($this->phar))->toBe('old');
});

it('sends gh only to the API of GitHub', function () {
    $this->gh = (new FakeGh)->loggedIn('theVosCache', 'owner-token')->answers(str_replace('api.github.com', 'api.example.com', $this->release), $this->new);

    expect(json_decode($this->release, true)['assets'][0]['url'])->toBe(GH_ASSET)
        ->and(($this->update)()->status)->toBe(UpdateStatus::Updated)
        ->and($this->http->asked)->toBe([GH_BROWSER]);
});

it('keeps the user\'s own gh settings from getting in the way, and never lets gh ask', function () {
    foreach (GH_FROM_THE_SHELL as $name) {
        // In both, as in a real process: Symfony only passes on what is in $_SERVER too.
        putenv("{$name}=from-the-shell");
        $_SERVER[$name] = 'from-the-shell';
    }
    $this->gh = (new FakeGh)->loggedIn('theVosCache', 'owner-token')->answers($this->release, $this->new);

    expect(($this->update)()->status)->toBe(UpdateStatus::Updated)
        ->and($this->gh->environment('auth'))->toBe(['GH_NO_UPDATE_NOTIFIER' => '1', 'GH_PROMPT_DISABLED' => '1', 'NO_COLOR' => '1'])
        ->and($this->gh->environment('api'))->toBe(['GH_NO_UPDATE_NOTIFIER' => '1', 'GH_PROMPT_DISABLED' => '1', 'GH_TOKEN' => 'owner-token', 'NO_COLOR' => '1']);
});

it('shows the token nowhere: not in arguments, messages or a dump', function () {
    $this->gh = (new FakeGh)->loggedIn('theVosCache', 'owner-token')->answers($this->release, $this->new)->fails('release', 'gh: bad header "token owner-token"');

    $result = ($this->update)(limitReached());

    expect($result->message)->toContain('bad header "token (hidden)"')
        ->and($result->message)->not->toContain('owner-token')
        ->and(implode("\n", $this->gh->calls()))->not->toContain('owner-token')
        ->and(print_r(new GhLogin('theVosCache', 'owner-token'), true))->not->toContain('owner-token');
});
