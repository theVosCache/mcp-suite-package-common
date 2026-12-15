<?php

declare(strict_types=1);

use TheVosCache\McpSuite\Common\Home\PharEnvironment;
use TheVosCache\McpSuite\Common\Tool;

it('points a PHAR at the .env in the tool\'s home and creates the home', function () {
    $userHome = temporaryFolder();

    $home = PharEnvironment::apply(app(), new Tool('demo'), inPhar: true, environment: ['HOME' => $userHome]);

    expect($home)->toBe($userHome.'/.demo')
        ->and(app()->environmentPath())->toBe($userHome.'/.demo')
        ->and(fileperms($home) & 0777)->toBe(0700);
});

it('takes <TOOL>_HOME over the user home', function () {
    $override = temporaryFolder().'/elsewhere';

    $home = PharEnvironment::apply(app(), new Tool('demo'), inPhar: true, environment: ['HOME' => '/nowhere', 'DEMO_HOME' => $override]);

    expect($home)->toBe($override)
        ->and(app()->environmentPath())->toBe($override);
});

it('leaves a checkout alone', function () {
    $before = app()->environmentPath();

    expect(PharEnvironment::apply(app(), new Tool('demo'), inPhar: false, environment: ['HOME' => temporaryFolder()]))->toBeNull()
        ->and(app()->environmentPath())->toBe($before);
});
