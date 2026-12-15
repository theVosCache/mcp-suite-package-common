<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Version;

/**
 * What git says about the checkout a build is made from.
 */
interface GitDescribe
{
    /** The latest tag reachable from HEAD, or null. */
    public function latestTag(): ?string;

    /** The tag HEAD is exactly on, or null. */
    public function exactTag(): ?string;

    /** Whether the working tree has no changes. */
    public function isClean(): bool;
}
