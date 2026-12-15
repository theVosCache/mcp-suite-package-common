<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use TheVosCache\McpSuite\Common\Support\AtomicFile;
use TheVosCache\McpSuite\Common\Time\LocalTime;
use TheVosCache\McpSuite\Common\Tool;
use TheVosCache\McpSuite\Common\Version\BuildPlanner;
use TheVosCache\McpSuite\Common\Version\BuildRunner;
use TheVosCache\McpSuite\Common\Version\GitDescribe;

/**
 * Builds the PHAR with its version worked out: the release on a clean checkout of a version tag, else the next patch
 * as dev; plus the next build number by the date rule (kept in builds/.build-number, raised only when the build
 * succeeded).
 */
final class BuildCommand extends Command
{
    protected $signature = 'build';

    protected $description = 'Build the PHAR with its version and build number';

    public function handle(Tool $tool, GitDescribe $git, BuildRunner $runner): int
    {
        $numberFile = (string) $this->laravel->make('mcp-suite-common.builds_path').DIRECTORY_SEPARATOR.'.build-number';
        $lastBuild = is_file($numberFile) ? trim((string) file_get_contents($numberFile)) : null;

        $version = BuildPlanner::version($git->latestTag(), $git->exactTag(), $git->isClean(), $lastBuild, Carbon::now()->setTimezone(LocalTime::zone()));
        $this->line("Building {$tool->displayName} {$version->display()}…");

        $code = $runner->build($version);
        if ($code !== self::SUCCESS) {
            $this->error("The build failed (exit code {$code}); the build number stays {$lastBuild}.");

            return self::FAILURE;
        }

        AtomicFile::write($numberFile, $version->build."\n", 0644);
        $this->info("Built {$tool->displayName} {$version->display()}.");

        return self::SUCCESS;
    }
}
