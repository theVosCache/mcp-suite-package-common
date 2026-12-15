<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Update;

/**
 * Puts an updated PHAR where the user may not write (such as /usr/local/bin). Only this last step runs as root.
 */
interface SudoInstaller
{
    public function install(string $new, string $target): bool;
}
