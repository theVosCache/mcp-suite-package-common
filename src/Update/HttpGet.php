<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Update;

/**
 * One HTTPS GET. A JSON request that gets 404 answers '{}'; other failures throw with a plain message.
 */
interface HttpGet
{
    public function get(string $url, bool $json = false): string;
}
