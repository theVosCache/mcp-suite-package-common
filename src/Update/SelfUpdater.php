<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Update;

use Closure;
use Humbug\SelfUpdate\Updater;
use TheVosCache\McpSuite\Common\Install\HomebrewCask;
use TheVosCache\McpSuite\Common\Tool;
use TheVosCache\McpSuite\Common\Version\Version;
use Throwable;

/**
 * Replaces a tool's PHAR with its latest GitHub release.
 *
 * Once the PHAR on disk is swapped, nothing more can be loaded from it: PHP reads the new file with the old one's
 * layout. So everything that runs after the swap (the result, the hook) is loaded before it, and the caller prints
 * with plain fwrite and exits. Where the user may not write the PHAR's folder, the update is made on a copy in a
 * private temporary folder and only the last step, putting it in place, runs with sudo.
 */
final class SelfUpdater
{
    public function __construct(
        private readonly Tool $tool,
        private readonly GithubReleaseStrategy $strategy,
        private readonly ?SudoInstaller $sudo = null,
    ) {}

    /**
     * @param  (Closure(): void)|null  $afterSwap  runs once the new PHAR is in place; it may only use code that is
     *                                             already loaded
     */
    public function run(string $pharPath, string $localVersion, ?Closure $afterSwap = null): UpdateResult
    {
        $name = $this->tool->displayName;
        // Load now what runs after the swap.
        class_exists(UpdateResult::class);
        class_exists(Version::class);
        UpdateStatus::Updated;

        $target = realpath($pharPath) ?: $pharPath;
        $cask = HomebrewCask::fromPath($target);
        if ($cask !== null) {
            return new UpdateResult(UpdateStatus::Failed, $cask->updateMessage(), $localVersion);
        }
        $withSudo = ! is_writable($target) || ! is_writable(dirname($target));
        $work = $withSudo ? $this->copyToTemp($target) : $target;
        if ($work === null) {
            return new UpdateResult(UpdateStatus::Failed, "{$name} was not updated: it could not make a temporary copy of itself.", $localVersion);
        }

        try {
            $this->strategy->setCurrentLocalVersion($localVersion);
            $updater = new Updater($work, false);
            $updater->setStrategyObject($this->strategy);

            if (! $updater->hasUpdate()) {
                $this->removeTemp($withSudo, $work);

                return $this->nothingToDo($localVersion);
            }

            $new = (string) $updater->getNewVersion();
            $updater->update();
        } catch (Throwable $exception) {
            $this->removeTemp($withSudo, $work);

            return new UpdateResult(UpdateStatus::Failed, "{$name} was not updated: {$exception->getMessage()}", $localVersion);
        }

        if ($withSudo) {
            $installer = $this->sudo ?? new TerminalSudoInstaller;
            if (! $installer->install($work, $target)) {
                return new UpdateResult(UpdateStatus::Failed, "{$name} was not updated: sudo did not put it in place. The new version is downloaded and checked; to install it yourself:\n  sudo install -m 0755 {$work} {$target}", $localVersion, $new);
            }
            $this->removeTemp(true, $work);
        }

        // The new PHAR is in place. Only code that already ran may run from here on.
        if ($afterSwap !== null) {
            try {
                $afterSwap();
            } catch (Throwable) {
                // The hook is best effort: the update itself is done.
            }
        }

        return new UpdateResult(UpdateStatus::Updated, "Updated {$name} from {$localVersion} to {$new}.", $localVersion, $new);
    }

    private function nothingToDo(string $localVersion): UpdateResult
    {
        $name = $this->tool->displayName;
        $latest = $this->strategy->latestRelease();
        if ($latest === null) {
            return new UpdateResult(UpdateStatus::NoRelease, "There is no {$name} release yet. If its repository is private: `gh auth login`, with an account that can see it.", $localVersion);
        }

        $local = Version::tryParse($localVersion);
        $remote = Version::tryParse($latest);
        if ($local !== null && $remote !== null && $local->sameVersionAs($remote)) {
            return new UpdateResult(UpdateStatus::UpToDate, "{$name} {$local->display()} is the latest release.", $localVersion, $latest);
        }

        return new UpdateResult(UpdateStatus::LocalNewer, "This {$name} ({$localVersion}) is newer than the latest release ({$latest}); it stays as it is.", $localVersion, $latest);
    }

    /**
     * A copy of the PHAR in a new temporary folder only the user can read, to update there.
     */
    private function copyToTemp(string $target): ?string
    {
        $folder = sys_get_temp_dir().DIRECTORY_SEPARATOR.$this->tool->name.'-update-'.bin2hex(random_bytes(6));
        $copy = $folder.DIRECTORY_SEPARATOR.basename($target);
        if (! @mkdir($folder, 0700) || ! @copy($target, $copy)) {
            return null;
        }
        chmod($copy, 0755);

        return $copy;
    }

    /**
     * Removes the temporary folder of copyToTemp (only PHP's own functions: this also runs after the swap).
     */
    private function removeTemp(bool $withSudo, string $work): void
    {
        if (! $withSudo) {
            return;
        }
        foreach (glob(dirname($work).DIRECTORY_SEPARATOR.'*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir(dirname($work));
    }
}
