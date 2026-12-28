<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Update;

use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * GET requests to GitHub through the user's gh CLI. It never asks anything, and every call ends by itself.
 */
final readonly class GhCli
{
    /**
     * @param  float  $loginSeconds  long on purpose: `gh auth token` may refresh an expiring login, and stopping it
     *                               halfway can lose that login
     */
    public function __construct(private float $loginSeconds = 120.0) {}

    /**
     * The login of the repository's owner when gh has it, else the active one; null when gh is not installed or has
     * no login.
     *
     * @throws GhProblem when gh does not answer
     */
    public function login(string $owner): ?GhLogin
    {
        $gh = (new ExecutableFinder)->find('gh');
        if ($gh === null) {
            return null;
        }

        foreach ($owner === '' ? [null] : [$owner, null] as $account) {
            $process = $this->run([$gh, 'auth', 'token', '--hostname', 'github.com', ...($account === null ? [] : ['--user', $account])], $this->loginSeconds);
            $token = trim($process->getOutput());
            if ($process->isSuccessful() && $token !== '') {
                return new GhLogin($account, $token);
            }
        }

        return null;
    }

    /**
     * The token goes in gh's environment and not in its arguments, which other programs can see. With a token given
     * this way gh does not refresh the login, so stopping it after $seconds is safe.
     *
     * @throws GhProblem
     */
    public function get(GhLogin $login, string $url, string $accept, float $seconds): string
    {
        $gh = (new ExecutableFinder)->find('gh') ?? throw new GhProblem('gh is not installed');
        $process = $this->run([$gh, 'api', '--header', "Accept: {$accept}", $url], $seconds, ['GH_TOKEN' => $login->token]);
        if (! $process->isSuccessful()) {
            $said = self::lastLine(str_replace($login->token, '(hidden)', $process->getErrorOutput()));

            throw new GhProblem($said === '' ? "gh ended with exit code {$process->getExitCode()}" : $said, str_contains($said, 'HTTP 404'));
        }

        return $process->getOutput();
    }

    /**
     * @param  list<string>  $command
     * @param  array<string, string>  $environment
     */
    private function run(array $command, float $seconds, array $environment = []): Process
    {
        // false takes a variable away: a token or host from the user's shell would win from gh's own logins, and the
        // others change what gh writes.
        $process = new Process($command, null, [
            'GH_TOKEN' => false, 'GITHUB_TOKEN' => false, 'GH_HOST' => false,
            'GH_DEBUG' => false, 'DEBUG' => false, 'GH_FORCE_TTY' => false, 'CLICOLOR_FORCE' => false,
            'GH_PROMPT_DISABLED' => '1', 'GH_NO_UPDATE_NOTIFIER' => '1', 'NO_COLOR' => '1',
            ...$environment,
        ], null, $seconds);

        try {
            $process->run();
        } catch (ProcessTimedOutException) {
            throw new GhProblem("gh did not answer within {$seconds} seconds");
        } catch (Throwable) {
            throw new GhProblem('gh could not be started');
        }

        return $process;
    }

    /**
     * The last line gh wrote, without characters that steer a terminal.
     */
    private static function lastLine(string $text): string
    {
        $lines = preg_split('/\R/', trim($text)) ?: [];

        return mb_substr(trim((string) preg_replace('/[\p{Cc}\p{Cf}]+/u', ' ', mb_scrub((string) end($lines), 'UTF-8'))), 0, 300);
    }
}
