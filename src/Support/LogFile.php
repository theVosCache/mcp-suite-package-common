<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Support;

/**
 * A tool's own log file (0600): one line per entry, with the time in UTC. Past its maximum size it is kept once as
 * `<name>.1` and started again. Logging never stops the tool: a line that cannot be written is lost. Never write a
 * secret or the parameters of a call.
 */
final readonly class LogFile
{
    public function __construct(public string $path, private int $maxBytes = 5_000_000) {}

    public function write(string $line): void
    {
        $folder = dirname($this->path);
        if (! is_dir($folder)) {
            @mkdir($folder, 0700, true);
        }
        clearstatcache(true, $this->path);
        if (is_file($this->path) && (int) @filesize($this->path) >= $this->maxBytes) {
            @rename($this->path, $this->path.'.1');
        }
        $line = (string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', $line);
        $umask = umask(0077);
        try {
            @file_put_contents($this->path, '['.gmdate('Y-m-d\TH:i:s\Z')."] {$line}\n", FILE_APPEND | LOCK_EX);
        } finally {
            umask($umask);
        }
    }

    /**
     * The last lines, oldest first.
     *
     * @return list<string>
     */
    public function tail(int $lines): array
    {
        return self::tailOf($this->path, $lines);
    }

    /**
     * The last lines of any text file, read from its end (at most the last megabyte).
     *
     * @return list<string>
     */
    public static function tailOf(string $path, int $lines): array
    {
        clearstatcache(true, $path);
        if ($lines < 1 || ! is_file($path)) {
            return [];
        }
        $size = (int) @filesize($path);
        $from = max(0, $size - 1_048_576);
        $text = (string) @file_get_contents($path, false, null, $from);
        if ($from > 0) {
            // The first line is cut off somewhere in its middle.
            $text = (string) substr($text, (int) strpos($text, "\n") + 1);
        }
        $text = rtrim($text, "\n");

        return $text === '' ? [] : array_slice(explode("\n", $text), -$lines);
    }
}
