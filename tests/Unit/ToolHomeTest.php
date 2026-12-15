<?php

declare(strict_types=1);

use TheVosCache\McpSuite\Common\Home\ToolHome;
use TheVosCache\McpSuite\Common\Tool;

it('lives in ~/.<tool> when running as a PHAR', function () {
    $home = ToolHome::resolve(new Tool('mcp-suite'), override: null, inPhar: true, userHome: '/Users/me', checkoutStorage: '/code/storage');

    expect($home)->toBe('/Users/me/.mcp-suite');
});

it('lives in storage/<tool> in a checkout', function () {
    $home = ToolHome::resolve(new Tool('mcp-suite'), override: null, inPhar: false, userHome: '/Users/me', checkoutStorage: '/code/storage');

    expect($home)->toBe('/code/storage/mcp-suite');
});

it('takes the override in both cases, with ~ read from the user home', function (bool $inPhar) {
    $tool = new Tool('mcp-suite');

    expect(ToolHome::resolve($tool, '/tmp/elsewhere/', $inPhar, '/Users/me', '/code/storage'))->toBe('/tmp/elsewhere')
        ->and(ToolHome::resolve($tool, '~/other', $inPhar, '/Users/me', '/code/storage'))->toBe('/Users/me/other');
})->with([true, false]);

it('uses the tool\'s own home folder name', function () {
    $tool = new Tool('aibus', homeFolder: '.ai-bus');

    expect(ToolHome::resolve($tool, null, true, '/Users/me/', '/code/storage'))->toBe('/Users/me/.ai-bus');
});

it('refuses to guess when a PHAR has no user home and no override', function () {
    expect(fn () => ToolHome::resolve(new Tool('mcp-suite'), null, true, null, '/code/storage'))
        ->toThrow(RuntimeException::class, 'MCP_SUITE_HOME');
});

it('reads the user home from HOME', function () {
    expect(ToolHome::userHome(['HOME' => '/Users/me']))->toBe('/Users/me')
        ->and(ToolHome::userHome(['USERPROFILE' => 'C:\\Users\\me']))->toBe('C:\\Users\\me')
        ->and(ToolHome::userHome([]))->toBeNull();
});
