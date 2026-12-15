<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Home;

use TheVosCache\McpSuite\Common\Support\AtomicFile;

/**
 * The tool's home folder in this process (see ToolHome).
 */
final readonly class HomeFolder
{
    public function __construct(public string $path) {}

    /**
     * A path inside the home: in('run', 'gateway.sock').
     */
    public function in(string ...$parts): string
    {
        return implode(DIRECTORY_SEPARATOR, [$this->path, ...$parts]);
    }

    /**
     * Creates the home (0700) when it is not there.
     */
    public function ensure(): void
    {
        AtomicFile::ensureDirectory($this->path);
    }
}
