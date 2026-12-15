<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Home;

use Illuminate\Contracts\Foundation\Application;
use TheVosCache\McpSuite\Common\Support\AtomicFile;
use TheVosCache\McpSuite\Common\Tool;

/**
 * For a tool's bootstrap/app.php, before the app boots: the built PHAR reads its .env from the tool's home (created
 * when missing, 0700); a checkout reads the project's .env as usual.
 *
 *     PharEnvironment::apply($app, new Tool('mcp-suite'));
 */
final class PharEnvironment
{
    /**
     * @param  array<string, string>|null  $environment  for tests; the process environment by default
     * @return string|null the home used, or null in a checkout
     */
    public static function apply(Application $app, Tool $tool, ?bool $inPhar = null, ?array $environment = null): ?string
    {
        $inPhar ??= \Phar::running() !== '';
        if (! $inPhar) {
            return null;
        }

        $environment ??= getenv();
        $home = ToolHome::resolve($tool, $environment[$tool->env('HOME')] ?? null, true, ToolHome::userHome($environment), $app->storagePath());

        AtomicFile::ensureDirectory($home);
        $app->useEnvironmentPath($home);

        return $home;
    }
}
