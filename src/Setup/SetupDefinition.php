<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Setup;

use Illuminate\Console\Command;

/**
 * What a tool's `setup` asks and does. A tool binds its own in its service provider.
 */
interface SetupDefinition
{
    /**
     * @return list<Setting>
     */
    public function settings(): array;

    /**
     * Runs after the settings are saved and before the tool counts as set up (start or install its service, for
     * example). False when it failed; the command has already said why.
     */
    public function afterSetup(Command $command): bool;

    /**
     * Commands of the tool that may run before setup, on top of the harmless ones the package allows.
     *
     * @return list<string>
     */
    public function allowedBeforeSetup(): array;
}
