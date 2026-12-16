<?php

declare(strict_types=1);

use TheVosCache\McpSuite\Common\Secrets\SecretProblem;
use TheVosCache\McpSuite\Common\Secrets\SecretStore;

function secretStore(string $home, string $madeBy = 'demo'): SecretStore
{
    return new SecretStore($home.'/secrets.json', $home.'/secret.key', $madeBy);
}

it('creates its key with the first secret, and keeps every value encrypted in private files', function () {
    $home = temporaryFolder().'/home';
    $store = secretStore($home);
    expect(file_exists($home.'/secret.key'))->toBeFalse();

    $store->set('search', 'tw_live_abc123');

    clearstatcache();
    $file = (string) file_get_contents($home.'/secrets.json');
    expect(fileperms($home.'/secret.key') & 0777)->toBe(0600)
        ->and(fileperms($home.'/secrets.json') & 0777)->toBe(0600)
        ->and(fileperms($home) & 0777)->toBe(0700)
        ->and($file)->not->toContain('tw_live_abc123')->not->toContain(base64_encode('tw_live_abc123'))
        ->and(secretStore($home)->get('search'))->toBe('tw_live_abc123');
});

it('says whether a secret is set and lists the names', function () {
    $home = temporaryFolder();
    $store = secretStore($home);
    $store->set('workspace.b.toggl', 'b-token');
    $store->set('workspace.a.toggl', 'a-token');

    expect($store->has('workspace.a.toggl'))->toBeTrue()
        ->and($store->has('workspace.c.toggl'))->toBeFalse()
        ->and($store->names())->toBe(['workspace.a.toggl', 'workspace.b.toggl'])
        ->and($store->get('workspace.c.toggl'))->toBeNull();
});

it('lists names, when they were set and the last four characters only', function () {
    $store = secretStore(temporaryFolder());
    $store->set('search', 'tw_live_abc123');
    $store->set('short', 'abc');

    $list = $store->list();

    expect(array_column($list, 'name'))->toBe(['search', 'short'])
        ->and($list[0]['last4'])->toBe('…c123')
        ->and($list[1]['last4'])->toBeNull()
        ->and($list[0]['readable'])->toBeTrue()
        ->and(json_encode($list))->not->toContain('tw_live');
});

it('replaces a value set again', function () {
    $store = secretStore(temporaryFolder());
    $store->set('search', 'first-value');

    $store->set('search', 'second-value');

    expect($store->get('search'))->toBe('second-value')->and($store->names())->toBe(['search']);
});

it('forgets a secret', function () {
    $store = secretStore(temporaryFolder());
    $store->set('search', 'x1234');

    expect($store->forget('search'))->toBeTrue()
        ->and($store->forget('search'))->toBeFalse()
        ->and($store->get('search'))->toBeNull()
        ->and($store->list())->toBe([]);
});

it('binds a value to its name: a value moved to another name does not decrypt', function () {
    $home = temporaryFolder();
    $store = secretStore($home);
    $store->set('a', 'value-a');
    $store->set('b', 'value-b');
    $data = json_decode((string) file_get_contents($home.'/secrets.json'), true);
    $data['secrets']['b'] = $data['secrets']['a'];
    file_put_contents($home.'/secrets.json', json_encode($data));

    expect(secretStore($home)->get('b'))->toBeNull()
        ->and(secretStore($home)->list()[1]['readable'])->toBeFalse();
});

it('never makes a new key over secrets that need the old one', function () {
    $home = temporaryFolder();
    secretStore($home)->set('search', 'tw_live_abc123');
    $before = (string) file_get_contents($home.'/secrets.json');
    unlink($home.'/secret.key');
    $store = secretStore($home);

    expect(fn () => $store->set('other', 'x'))->toThrow(SecretProblem::class, 'secret.key is gone')
        ->and(file_exists($home.'/secret.key'))->toBeFalse()
        ->and((string) file_get_contents($home.'/secrets.json'))->toBe($before)
        ->and($store->list()[0])->toMatchArray(['name' => 'search', 'readable' => false])
        ->and($store->get('search'))->toBeNull();
});

it('refuses a key file it did not make, naming the tool that makes them', function () {
    $home = temporaryFolder();
    file_put_contents($home.'/secret.key', "not a key\n");

    secretStore($home, 'togglmultitimer')->get('search');
})->throws(SecretProblem::class, 'is not a key togglmultitimer made');

it('refuses a name that is not a plain name', function () {
    secretStore(temporaryFolder())->set('bad name', 'x');
})->throws(SecretProblem::class, "'bad name' cannot be a secret name");

it('refuses an empty value', function () {
    secretStore(temporaryFolder())->set('search', '');
})->throws(SecretProblem::class, 'cannot be empty');

it('never puts a value in the message of a problem', function () {
    $home = temporaryFolder();
    secretStore($home)->set('search', 'tw_live_abc123');
    unlink($home.'/secret.key');

    try {
        secretStore($home)->set('search', 'tw_live_new456');
    } catch (SecretProblem $problem) {
        expect($problem->getMessage())->not->toContain('tw_live');

        return;
    }

    $this->fail('No problem was raised.');
});

it('forgets its key from memory when wiped, and reads it again after', function () {
    $home = temporaryFolder();
    $store = secretStore($home);
    $store->set('search', 'value-1234');

    $store->wipe();

    expect($store->get('search'))->toBe('value-1234');
});

it('names the tool\'s own way to forget a secret when the key is gone', function () {
    $home = temporaryFolder();
    secretStore($home)->set('search', 'tw_live_abc123');
    unlink($home.'/secret.key');
    $store = new SecretStore($home.'/secrets.json', $home.'/secret.key', 'demo', 'demo secret:forget <name>');

    $store->set('other', 'x');
})->throws(SecretProblem::class, 'forget those secrets (demo secret:forget <name>) before setting new ones');
