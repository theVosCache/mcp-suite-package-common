<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Update;

use RuntimeException;

/**
 * A call to the gh CLI that failed, with why in plain words (never the token).
 */
final class GhProblem extends RuntimeException
{
    public function __construct(string $message, public readonly bool $notFound = false)
    {
        parent::__construct($message);
    }
}
