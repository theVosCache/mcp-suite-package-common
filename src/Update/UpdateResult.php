<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Update;

/**
 * What a self-update did, with a plain sentence for the user.
 */
final readonly class UpdateResult
{
    public function __construct(
        public UpdateStatus $status,
        public string $message,
        public string $from,
        public ?string $to = null,
    ) {}
}
