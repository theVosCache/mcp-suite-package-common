<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Setup;

use Illuminate\Support\Env;
use TheVosCache\McpSuite\Common\Tool;

/**
 * Whether the tool is set up (`<TOOL>_SETUP_EXECUTED=true`, written by `setup` when it succeeded), and which commands
 * may run before that: setup itself, the ones that change nothing, and those the tool allows.
 */
final class SetupGuard
{
    /** Commands that always run, also before setup (Homebrew runs `serve:stop` before it removes a version). */
    public const ALWAYS = ['setup', 'list', 'help', 'completion', '_complete', 'self-update', 'selfupdate', 'serve:stop', 'build', 'app:build'];

    public function __construct(private readonly Tool $tool, private readonly SetupDefinition $definition) {}

    public function isSetUp(): bool
    {
        return filter_var(Env::get($this->tool->env('SETUP_EXECUTED'), false), FILTER_VALIDATE_BOOLEAN);
    }

    public function blocks(?string $command): bool
    {
        if ($command === null || $this->isSetUp()) {
            return false;
        }

        return ! in_array($command, [...self::ALWAYS, ...$this->definition->allowedBeforeSetup()], true)
            && ! str_starts_with($command, 'make:');
    }

    public function message(): string
    {
        return "{$this->tool->displayName} is not set up yet. Run `{$this->tool->name} setup` first.";
    }
}
