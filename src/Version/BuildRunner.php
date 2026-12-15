<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Version;

/**
 * Builds the tool's PHAR with this version; the exit code of the build.
 */
interface BuildRunner
{
    public function build(Version $version): int;
}
