<?php

declare(strict_types=1);

namespace Tests\Support;

use RuntimeException;
use TheVosCache\McpSuite\Common\Update\HttpGet;

/**
 * Answers GET requests from a list of URL => body; records every URL asked.
 */
final class FakeHttpGet implements HttpGet
{
    /** @var list<string> */
    public array $asked = [];

    /**
     * @param  array<string, string>  $responses
     */
    public function __construct(private array $responses = []) {}

    public function respond(string $url, string $body): void
    {
        $this->responses[$url] = $body;
    }

    public function get(string $url, bool $json = false): string
    {
        $this->asked[] = $url;

        if (! array_key_exists($url, $this->responses)) {
            if ($json) {
                return '{}';
            }

            throw new RuntimeException("Could not reach {$url}.");
        }

        return $this->responses[$url];
    }
}
