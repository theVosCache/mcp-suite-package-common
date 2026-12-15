<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Setup;

use Illuminate\Console\Command;

/**
 * The setup of a tool that binds none: no settings and nothing to run afterwards.
 */
final class BasicSetup implements SetupDefinition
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
        return [];
    }
}
