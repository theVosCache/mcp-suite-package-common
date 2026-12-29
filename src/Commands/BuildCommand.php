<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Commands;

use Illuminate\Console\Command;
use TheVosCache\McpSuite\Common\Tool;
use TheVosCache\McpSuite\Common\Version\BuildPlanner;
use TheVosCache\McpSuite\Common\Version\BuildRunner;
use TheVosCache\McpSuite\Common\Version\GitDescribe;

/**
 * Builds the PHAR with its version worked out: the release on a clean checkout of a version tag, else the next patch
 * as dev.
 */
final class BuildCommand extends Command
{
    protected $signature = 'build';

    protected $description = 'Build the PHAR with its version';

    public function handle(Tool $tool, GitDescribe $git, BuildRunner $runner): int
    {
        $version = BuildPlanner::version($git->latestTag(), $git->exactTag(), $git->isClean());
        $this->line("Building {$tool->displayName} {$version->display()}…");

        $code = $runner->build($version);
        if ($code !== self::SUCCESS) {
            $this->error("The build failed (exit code {$code}).");

            return self::FAILURE;
        }

        $this->info("Built {$tool->displayName} {$version->display()}.");

        return self::SUCCESS;
    }
}
