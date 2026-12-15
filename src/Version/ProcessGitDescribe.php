<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Version;

use Symfony\Component\Process\Process;

final class ProcessGitDescribe implements GitDescribe
{
    public function __construct(private readonly string $directory) {}

    public function latestTag(): ?string
    {
        return $this->git(['describe', '--tags', '--abbrev=0']);
    }

    public function exactTag(): ?string
    {
        return $this->git(['describe', '--tags', '--exact-match']);
    }

    public function isClean(): bool
    {
        return $this->git(['status', '--porcelain'], emptyIsNull: false) === '';
    }

    /**
     * @param  list<string>  $arguments
     */
    private function git(array $arguments, bool $emptyIsNull = true): ?string
    {
        $process = new Process(['git', ...$arguments], $this->directory);
        $process->run();
        if (! $process->isSuccessful()) {
            return null;
        }
        $output = trim($process->getOutput());

        return $output === '' && $emptyIsNull ? null : $output;
    }
}
