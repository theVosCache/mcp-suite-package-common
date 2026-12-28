<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common;

use Illuminate\Support\Env;
use Illuminate\Support\ServiceProvider;
use TheVosCache\McpSuite\Common\Commands\BuildCommand;
use TheVosCache\McpSuite\Common\Commands\SelfUpdateCommand;
use TheVosCache\McpSuite\Common\Commands\SetupCommand;
use TheVosCache\McpSuite\Common\Home\HomeFolder;
use TheVosCache\McpSuite\Common\Home\ToolHome;
use TheVosCache\McpSuite\Common\Setup\BasicSetup;
use TheVosCache\McpSuite\Common\Setup\SetupDefinition;
use TheVosCache\McpSuite\Common\Time\LocalTime;
use TheVosCache\McpSuite\Common\Update\GhCli;
use TheVosCache\McpSuite\Common\Update\GhHttpGet;
use TheVosCache\McpSuite\Common\Update\GithubReleaseStrategy;
use TheVosCache\McpSuite\Common\Update\HttpGet;
use TheVosCache\McpSuite\Common\Update\StreamHttpGet;
use TheVosCache\McpSuite\Common\Version\ArtisanBuildRunner;
use TheVosCache\McpSuite\Common\Version\BuildRunner;
use TheVosCache\McpSuite\Common\Version\GitDescribe;
use TheVosCache\McpSuite\Common\Version\ProcessGitDescribe;

/**
 * Wires the package into a tool once the tool binds its Tool (in its own service provider's register()): the home
 * folder, the display zone, and the `build`, `setup` and (with a release source) `self-update` commands. A tool that
 * keeps Laravel Zero's own self-update should remove it in config/commands.php.
 */
final class CommonServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bindIf(SetupDefinition::class, BasicSetup::class);
        $this->app->bindIf(GitDescribe::class, fn () => new ProcessGitDescribe($this->app->basePath()));
        $this->app->bindIf(BuildRunner::class, ArtisanBuildRunner::class);
        $this->app->bindIf(HttpGet::class, function () {
            $tool = $this->app->make(Tool::class);

            return new GhHttpGet(new StreamHttpGet($tool->name.'-self-update'), new GhCli, explode('/', (string) $tool->repository)[0]);
        });
        $this->app->bindIf(GithubReleaseStrategy::class);
        $this->app->bindIf('mcp-suite-common.env_file', fn () => $this->app->environmentFilePath());
        $this->app->bindIf('mcp-suite-common.builds_path', fn () => $this->app->basePath('builds'));
    }

    public function boot(): void
    {
        if (! $this->app->bound(Tool::class)) {
            return;
        }

        $tool = $this->app->make(Tool::class);

        $this->app->singleton(HomeFolder::class, fn () => new HomeFolder(ToolHome::current($tool, $this->app->storagePath())));

        $zone = Env::get($tool->env('TIMEZONE'));
        LocalTime::configure(is_string($zone) ? $zone : null);

        if ($this->app->runningInConsole()) {
            $this->commands([BuildCommand::class, SetupCommand::class]);

            // Laravel Zero's updater registers its own `self-update` in a PHAR, after the tool's providers booted;
            // the later one wins a name, so this one is added once every provider has booted.
            if ($tool->repository !== null && $tool->asset !== null) {
                $this->app->booted(fn () => $this->commands([SelfUpdateCommand::class]));
            }
        }
    }
}
