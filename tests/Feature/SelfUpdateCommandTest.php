<?php

declare(strict_types=1);

use TheVosCache\McpSuite\Common\Tool;

it('refuses in a checkout: only the built PHAR updates itself', function () {
    useTool(new Tool('demo', displayName: 'Demo', repository: 'theVosCache/demo', asset: 'demo'));

    $this->artisan('self-update')
        ->expectsOutputToContain('Only the built Demo updates itself')
        ->assertFailed();
});

it('also answers to selfupdate, without the dash', function () {
    useTool(new Tool('demo', displayName: 'Demo', repository: 'theVosCache/demo', asset: 'demo'));

    $this->artisan('selfupdate')
        ->expectsOutputToContain('Only the built Demo updates itself')
        ->assertFailed();
});
