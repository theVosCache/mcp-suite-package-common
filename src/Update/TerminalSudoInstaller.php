<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Update;

/**
 * Runs sudo in the terminal, so it can ask the password: the old PHAR is kept as <name>-old.phar next to it and the
 * new one is moved over it in one step.
 */
final class TerminalSudoInstaller implements SudoInstaller
{
    public function install(string $new, string $target): bool
    {
        $process = proc_open($this->command($new, $target), [STDIN, STDOUT, STDERR], $pipes);

        return is_resource($process) && proc_close($process) === 0;
    }

    /**
     * @return list<string>
     */
    public function command(string $new, string $target): array
    {
        $script = 'cp -p "$1" "$2" && cp "$3" "$1.new" && chmod 0755 "$1.new" && mv -f "$1.new" "$1"';
        $backup = dirname($target).DIRECTORY_SEPARATOR.basename($target, '.phar').'-old.phar';

        return ['sudo', 'sh', '-c', $script, 'sh', $target, $backup, $new];
    }
}
