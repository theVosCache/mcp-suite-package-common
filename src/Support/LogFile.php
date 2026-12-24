<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Support;

/**
 * A tool's own log file (0600): one line per entry, with the time in UTC. Past its maximum size it is kept once as
 * `<name>.1` and started again; `<name>.lock` keeps two writers apart. Logging never stops the tool: a line that cannot be written is lost. Never write a
 * secret or the parameters of a call.
 */
final readonly class LogFile
{
    private const int TAIL_BYTES = 1_048_576;

    public function __construct(public string $path, private int $maxBytes = 5_000_000) {}

    public function write(string $line): void
    {
        $folder = dirname($this->path);
        if (! is_dir($folder)) {
            @mkdir($folder, 0700, true);
        }
        $line = (string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', $line);
        $umask = umask(0077);
        $lock = @fopen($this->path.'.lock', 'c');
        try {
            // Several processes may write: only one at a time starts the file again.
            if ($lock !== false) {
                @flock($lock, LOCK_EX);
            }
            clearstatcache(true, $this->path);
            if (is_file($this->path) && (int) @filesize($this->path) >= $this->maxBytes) {
                @rename($this->path, $this->path.'.1');
            }
            @file_put_contents($this->path, '['.gmdate('Y-m-d\TH:i:s\Z')."] {$line}\n", FILE_APPEND);
            @chmod($this->path, 0600);
        } finally {
            if ($lock !== false) {
                fclose($lock);
            }
            umask($umask);
        }
    }

    /**
     * The last lines, oldest first; also from the file before, when this one has not enough.
     *
     * @return list<string>
     */
    public function tail(int $lines): array
    {
        $now = self::tailOf($this->path, $lines);
        // Not when this file was too big to read whole: then lines in between would be missing.
        $whole = ! is_file($this->path) || filesize($this->path) <= self::TAIL_BYTES;

        return $whole ? [...self::tailOf($this->path.'.1', $lines - count($now)), ...$now] : $now;
    }

    /**
     * The last whole lines of any text file, read from its end (at most the last megabyte).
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
        $from = max(0, $size - self::TAIL_BYTES);
        $text = (string) @file_get_contents($path, false, null, $from);
        if ($from > 0) {
            // The first line is cut off somewhere in its middle; without an end in sight there is no whole line at all.
            $end = strpos($text, "\n");
            $text = $end === false ? '' : substr($text, $end + 1);
        }
        $text = rtrim($text, "\n");

        return $text === '' ? [] : array_slice(explode("\n", $text), -$lines);
    }
}
