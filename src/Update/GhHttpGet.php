<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Update;

use RuntimeException;

/**
 * Asks GitHub through the user's gh CLI when it is installed and logged in: that allows far more requests an hour and
 * shows private repositories. In every other case, also when a gh call fails, the request goes the way it went without
 * gh, so gh never breaks an update. After one failure gh is not tried again.
 */
final class GhHttpGet implements ReleaseHttpGet
{
    private const string API = 'https://api.github.com/';

    private ?GhLogin $login = null;

    private bool $askedForLogin = false;

    private ?GhProblem $problem = null;

    /**
     * @param  string  $owner  the account that owns the repository
     */
    public function __construct(
        private readonly HttpGet $http,
        private readonly GhCli $gh,
        private readonly string $owner,
        private readonly float $lookupSeconds = 30.0,
        private readonly float $downloadSeconds = 300.0,
    ) {}

    public function get(string $url, bool $json = false): string
    {
        $answer = $json ? $this->throughGh($url, 'application/vnd.github+json', $this->lookupSeconds) : null;
        if ($answer !== null && json_validate($answer)) {
            return $answer;
        }
        if ($answer !== null) {
            $this->problem = new GhProblem('gh gave no JSON');
        }

        $answer = $this->withoutGh($url, $json);
        if ($json && $this->problem !== null && ! $this->problem->notFound && trim($answer) === '{}') {
            // Not found without a login can also mean private, and gh could not tell which.
            throw new RuntimeException("GitHub shows nothing at {$url} without a login. {$this->ghToo()}");
        }

        return $answer;
    }

    public function download(string $browserUrl, ?string $apiUrl): string
    {
        return ($apiUrl === null ? null : $this->throughGh($apiUrl, 'application/octet-stream', $this->downloadSeconds))
            ?? $this->withoutGh($browserUrl, false);
    }

    /**
     * Null when it has to go without gh.
     */
    private function throughGh(string $url, string $accept, float $seconds): ?string
    {
        if ($this->problem !== null || ! str_starts_with($url, self::API)) {
            return null;
        }

        try {
            if (! $this->askedForLogin) {
                $this->askedForLogin = true;
                $this->login = $this->gh->login($this->owner);
            }

            return $this->login === null ? null : $this->gh->get($this->login, $url, $accept, $seconds);
        } catch (GhProblem $problem) {
            $this->problem = $problem;

            return null;
        }
    }

    private function withoutGh(string $url, bool $json): string
    {
        try {
            return $this->http->get($url, $json);
        } catch (RuntimeException $exception) {
            throw $this->problem === null ? $exception : new RuntimeException("{$exception->getMessage()} {$this->ghToo()}", previous: $exception);
        }
    }

    private function ghToo(): string
    {
        return 'With '.($this->login?->describe() ?? 'the gh CLI').' it failed too: '.rtrim((string) $this->problem?->getMessage(), '.').'.';
    }
}
