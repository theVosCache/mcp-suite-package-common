<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Update;

/**
 * An HttpGet that can choose where it gets a release file from. The address in GitHub's API takes a login, so it also
 * works for a private repository; the browser address works without one, and does not count for the API's limit.
 */
interface ReleaseHttpGet extends HttpGet
{
    public function download(string $browserUrl, ?string $apiUrl): string;
}
