<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Home;

use RuntimeException;
use TheVosCache\McpSuite\Common\Tool;

/**
 * Where a tool keeps its data: `~/.<tool>` in the built PHAR, `storage/<tool>` in a checkout, and `<TOOL>_HOME`
 * overrides both. `~` comes from the user's home, never written literally.
 */
final class ToolHome
{
    public static function resolve(Tool $tool, ?string $override, bool $inPhar, ?string $userHome, string $checkoutStorage): string
    {
        if ($override !== null && trim($override) !== '') {
            return self::expand(trim($override), $userHome, $tool);
        }

        if (! $inPhar) {
            return rtrim($checkoutStorage, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.$tool->name;
        }

        if ($userHome === null) {
            throw new RuntimeException("{$tool->displayName} cannot find your home folder (HOME is not set). Set {$tool->env('HOME')} to the folder it should use.");
        }

        return rtrim($userHome, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.$tool->homeFolderName();
    }

    /**
     * The home for this process: the override from the environment, the PHAR or a checkout, the user's home.
     */
    public static function current(Tool $tool, string $checkoutStorage): string
    {
        $override = getenv($tool->env('HOME'));

        return self::resolve(
            $tool,
            is_string($override) ? $override : (isset($_ENV[$tool->env('HOME')]) ? (string) $_ENV[$tool->env('HOME')] : null),
            \Phar::running() !== '',
            self::userHome(getenv()),
            $checkoutStorage,
        );
    }

    /**
     * @param  array<string, string>  $environment
     */
    public static function userHome(array $environment): ?string
    {
        foreach (['HOME', 'USERPROFILE'] as $key) {
            if (isset($environment[$key]) && $environment[$key] !== '') {
                return $environment[$key];
            }
        }

        return null;
    }

    private static function expand(string $path, ?string $userHome, Tool $tool): string
    {
        if ($path === '~' || str_starts_with($path, '~/')) {
            if ($userHome === null) {
                throw new RuntimeException("{$tool->env('HOME')} starts with ~, but HOME is not set.");
            }
            $path = rtrim($userHome, DIRECTORY_SEPARATOR).substr($path, 1);
        }

        return rtrim($path, DIRECTORY_SEPARATOR);
    }
}
