<?php

declare(strict_types=1);

use Symfony\Component\Process\Process;
use TheVosCache\McpSuite\Common\Time\LocalTime;
use TheVosCache\McpSuite\Common\Update\StreamHttpGet;

/** A web server on this computer that answers every request with these headers. */
beforeEach(function () {
    $this->serve = function (int $status, array $headers = [], string $body = 'the body'): string {
        $router = temporaryFolder().'/router.php';
        file_put_contents($router, '<?php http_response_code('.$status.'); foreach ('.var_export($headers, true).' as $header) { header($header); } echo '.var_export($body, true).';');
        $this->server = new Process([PHP_BINARY, '-S', '127.0.0.1:0', $router]);
        $this->server->start();
        $address = '';
        $this->server->waitUntil(function (string $type, string $output) use (&$address): bool {
            $found = preg_match('#\((http://127\.0\.0\.1:\d+)\) started#', $output, $match) === 1;
            $address = $match[1] ?? '';

            return $found;
        });

        return $address;
    };
    $this->server = null;
    LocalTime::use('Europe/Amsterdam');
});

afterEach(function () {
    $this->server?->stop(0);
    LocalTime::reset();
});

it('says until when the limit without a login lasts, and what avoids it', function (int $status) {
    $url = ($this->serve)($status, ['X-RateLimit-Remaining: 0', 'X-RateLimit-Reset: '.gmmktime(13, 30, 0, 12, 28, 2026)]);

    expect(fn () => (new StreamHttpGet('demo'))->get($url, true))
        ->toThrow(RuntimeException::class, "GitHub's limit for requests without a login is reached until 14:30. Try again later, or log in with the gh CLI (`gh auth login`), which avoids this limit.");
})->with([403, 429]);

it('does not call another refusal the limit', function () {
    $url = ($this->serve)(403, ['X-RateLimit-Remaining: 12']);

    expect(fn () => (new StreamHttpGet('demo'))->get($url))->toThrow(RuntimeException::class, 'answered HTTP 403.');
});

it('gives the body, and nothing found as {} for JSON', function () {
    expect((new StreamHttpGet('demo'))->get(($this->serve)(200)))->toBe('the body');
    $this->server->stop(0);
    expect((new StreamHttpGet('demo'))->get(($this->serve)(404), true))->toBe('{}');
});
