<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Version;

use Illuminate\Contracts\Console\Kernel;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Runs Laravel Zero's `app:build` with the version.
 */
final class ArtisanBuildRunner implements BuildRunner
{
    public function __construct(private readonly Kernel $kernel, private readonly ?OutputInterface $output = null) {}

    public function build(Version $version): int
    {
        return $this->kernel->call('app:build', ['--build-version' => (string) $version], $this->output);
    }
}
