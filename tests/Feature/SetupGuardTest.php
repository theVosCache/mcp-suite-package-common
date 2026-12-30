<?php

declare(strict_types=1);

use Illuminate\Console\Command;
use Illuminate\Foundation\Console\Kernel;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use TheVosCache\McpSuite\Common\Console\GuardsSetup;
use TheVosCache\McpSuite\Common\Setup\SetupDefinition;
use TheVosCache\McpSuite\Common\Setup\SetupGuard;
use TheVosCache\McpSuite\Common\Tool;

function guardWith(array $environment = []): SetupGuard
{
    useTool(new Tool('demo'), $environment);
    app()->instance(SetupDefinition::class, new class implements SetupDefinition
    {
        public function settings(): array
        {
            return [];
        }

        public function afterSetup(Command $command): bool
        {
            return true;
        }

        public function allowedBeforeSetup(): array
        {
            return ['demo:hello', 'mcp:start'];
        }
    });

    return app(SetupGuard::class);
}

it('blocks every command but the harmless ones until setup ran', function () {
    $guard = guardWith();

    expect($guard->isSetUp())->toBeFalse()
        ->and($guard->blocks('demo:work'))->toBeTrue()
        ->and($guard->blocks('setup'))->toBeFalse()
        ->and($guard->blocks('list'))->toBeFalse()
        ->and($guard->blocks('help'))->toBeFalse()
        ->and($guard->blocks('self-update'))->toBeFalse()
        ->and($guard->blocks('selfupdate'))->toBeFalse()
        ->and($guard->blocks('serve:stop'))->toBeFalse()
        ->and($guard->blocks('build'))->toBeFalse()
        ->and($guard->blocks('make:command'))->toBeFalse()
        ->and($guard->blocks('demo:hello'))->toBeFalse()
        ->and($guard->blocks('mcp:start'))->toBeFalse()
        ->and($guard->blocks(null))->toBeFalse()
        ->and($guard->message())->toBe('demo is not set up yet. Run `demo setup` first.');
});

it('lets everything through once setup ran', function () {
    $guard = guardWith(['DEMO_SETUP_EXECUTED' => 'true']);

    expect($guard->isSetUp())->toBeTrue()
        ->and($guard->blocks('demo:work'))->toBeFalse();
});

it('stops a blocked command in the console kernel', function () {
    guardWith();
    $kernel = new class(app(), app('events')) extends Kernel
    {
        use GuardsSetup;
    };
    $errors = fopen('php://memory', 'w+');
    $kernel::$errorStream = $errors;

    $code = $kernel->handle(new ArrayInput(['command' => 'demo:work']), new NullOutput);

    rewind($errors);
    expect($code)->toBe(1)
        ->and(stream_get_contents($errors))->toContain('demo is not set up yet');

});
