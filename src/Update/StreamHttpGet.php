<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Update;

use RuntimeException;

/**
 * HttpGet with PHP's own streams, so it works inside a PHAR without extra packages.
 */
final class StreamHttpGet implements HttpGet
{
    public function __construct(private readonly string $userAgent) {}

    public function get(string $url, bool $json = false): string
    {
        $context = stream_context_create(['http' => [
            'header' => "User-Agent: {$this->userAgent}\r\n".($json ? "Accept: application/vnd.github+json\r\n" : ''),
            'timeout' => 30,
            'ignore_errors' => true,
        ]]);
        $body = @file_get_contents($url, false, $context);

        // After a redirect (release files are) the headers of every response are there; the last status line counts.
        $status = 0;
        foreach ($http_response_header ?? [] as $header) {
            if (preg_match('/^HTTP\/\S+\s(\d{3})/', $header, $match) === 1) {
                $status = (int) $match[1];
            }
        }

        if ($body === false || $status === 0) {
            throw new RuntimeException("Could not reach {$url}. Check the network and try again.");
        }
        if ($status === 404 && $json) {
            return '{}';
        }
        if ($status >= 400) {
            throw new RuntimeException("{$url} answered HTTP {$status}.".($status === 403 ? ' GitHub may be limiting requests; try again later.' : ''));
        }

        return $body;
    }
}
