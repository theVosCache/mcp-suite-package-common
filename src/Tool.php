<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common;

use InvalidArgumentException;

/**
 * Who the tool is: its command name, how it calls itself to the user, the prefix of its settings in the .env, its
 * home folder in the user's home, and where its releases come from. A tool binds one in its service provider; the
 * package's parts read everything tool-specific from it.
 */
final readonly class Tool
{
    public string $displayName;

    public string $envPrefix;

    public function __construct(
        public string $name,
        ?string $displayName = null,
        ?string $envPrefix = null,
        private ?string $homeFolder = null,
        public ?string $repository = null,
        public ?string $asset = null,
    ) {
        if (preg_match('/^[a-z0-9][a-z0-9.-]*$/', $name) !== 1) {
            throw new InvalidArgumentException("'{$name}' cannot be a tool name: lowercase letters, digits, . and -, such as mcp-suite.");
        }

        $this->displayName = $displayName ?? $name;
        $this->envPrefix = $envPrefix ?? strtoupper(str_replace(['-', '.'], '_', $name));
    }

    /**
     * The .env key of one of the tool's settings: env('HOME') is MCP_SUITE_HOME for mcp-suite.
     */
    public function env(string $setting): string
    {
        return $this->envPrefix.'_'.$setting;
    }

    public function homeFolderName(): string
    {
        return $this->homeFolder ?? '.'.$this->name;
    }
}
