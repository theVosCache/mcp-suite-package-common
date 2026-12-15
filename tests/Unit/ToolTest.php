<?php

declare(strict_types=1);

use TheVosCache\McpSuite\Common\Tool;

it('derives the env prefix and the home folder name from the tool name', function () {
    $tool = new Tool('mcp-suite');

    expect($tool->name)->toBe('mcp-suite')
        ->and($tool->displayName)->toBe('mcp-suite')
        ->and($tool->envPrefix)->toBe('MCP_SUITE')
        ->and($tool->env('HOME'))->toBe('MCP_SUITE_HOME')
        ->and($tool->homeFolderName())->toBe('.mcp-suite');
});

it('takes a display name, an env prefix, a home folder and a release source', function () {
    $tool = new Tool('aibus', displayName: 'AI bus', envPrefix: 'AIBUS', homeFolder: '.ai-bus', repository: 'theVosCache/ai-bus-mcp', asset: 'aibus');

    expect($tool->displayName)->toBe('AI bus')
        ->and($tool->env('TIMEZONE'))->toBe('AIBUS_TIMEZONE')
        ->and($tool->homeFolderName())->toBe('.ai-bus')
        ->and($tool->repository)->toBe('theVosCache/ai-bus-mcp')
        ->and($tool->asset)->toBe('aibus');
});

it('refuses a name that cannot be a command or a folder', function (string $name) {
    expect(fn () => new Tool($name))->toThrow(InvalidArgumentException::class);
})->with(['', 'Mcp Suite', '../x', 'a/b', '-x']);
