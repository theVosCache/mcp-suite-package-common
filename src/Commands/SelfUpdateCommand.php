<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Commands;

use Illuminate\Console\Command;
use Phar;
use TheVosCache\McpSuite\Common\Install\HomebrewCask;
use TheVosCache\McpSuite\Common\Tool;
use TheVosCache\McpSuite\Common\Update\AfterUpdate;
use TheVosCache\McpSuite\Common\Update\SelfUpdater;
use TheVosCache\McpSuite\Common\Update\UpdateStatus;

/**
 * Updates the built PHAR to the tool's latest GitHub release. After the swap nothing new may load from the PHAR, so
 * the tool's AfterUpdate gets ready first, and the end is printed with plain fwrite and exit. A tool that Homebrew
 * installed is left to Homebrew.
 */
final class SelfUpdateCommand extends Command
{
    protected $signature = 'self-update';

    /** @var list<string> */
    protected $aliases = ['selfupdate'];

    protected $description = 'Update to the latest release on GitHub';

    public function handle(Tool $tool, SelfUpdater $updater): int
    {
        $phar = Phar::running(false);
        if ($phar === '') {
            $this->error("Only the built {$tool->displayName} updates itself. In a checkout, use git pull.");

            return self::FAILURE;
        }

        $cask = HomebrewCask::fromPath($phar);
        if ($cask !== null) {
            $this->error($cask->updateMessage());

            return self::FAILURE;
        }

        $after = $this->laravel->bound(AfterUpdate::class) ? $this->laravel->make(AfterUpdate::class) : null;
        $after?->prepare();

        $this->line("Looking for a new release of {$tool->displayName}…");
        $result = $updater->run($phar, (string) config('app.version'), $after === null ? null : fn () => $after->afterSwap());

        if ($result->status !== UpdateStatus::Updated) {
            $result->status === UpdateStatus::Failed ? $this->error($result->message) : $this->info($result->message);

            return $result->status === UpdateStatus::Failed ? self::FAILURE : self::SUCCESS;
        }

        fwrite(STDOUT, $result->message."\n".($after?->message() ?? '')
            ."Restart your AI sessions, so their {$tool->displayName} MCP processes run the new version too.\n");

        exit(0);
    }
}
