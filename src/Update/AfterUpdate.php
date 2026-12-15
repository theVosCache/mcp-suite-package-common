<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Update;

/**
 * What a tool does around the swap of its PHAR. prepare() runs before (connect to the service, load classes),
 * afterSwap() after: it may only use code that is already loaded (stop the service, so launchd starts the new one).
 */
interface AfterUpdate
{
    public function prepare(): void;

    public function afterSwap(): void;

    /** A line for the user after the update (end it with a newline), or ''. */
    public function message(): string;
}
