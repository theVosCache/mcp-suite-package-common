<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Console;

use TheVosCache\McpSuite\Common\Setup\SetupGuard;

/**
 * For the tool's console kernel: refuses every command until `setup` ran, except the allowed ones. Nothing is
 * printed on stdout (an MCP process's stdout is the protocol); the refusal goes to stderr.
 */
trait GuardsSetup
{
    /** @var resource|null for tests: where the refusal goes instead of STDERR */
    public static $errorStream = null;

    public function handle($input, $output = null)
    {
        $this->bootstrap();

        $guard = $this->app->make(SetupGuard::class);
        if ($guard->blocks($input->getFirstArgument())) {
            fwrite(self::$errorStream ?? STDERR, $guard->message().PHP_EOL);

            return 1;
        }

        return parent::handle($input, $output);
    }
}
