<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Setup;

use Dotenv\Dotenv;
use TheVosCache\McpSuite\Common\Support\AtomicFile;

/**
 * Reads and changes a .env file without losing what it does not know: a key's line is replaced (a commented-out one
 * too), a missing key is added, every other line stays as it was.
 */
final class EnvFile
{
    /**
     * @return array<string, string>
     */
    public static function read(string $path): array
    {
        if (! is_file($path)) {
            return [];
        }

        return array_map(static fn ($value): string => (string) $value, Dotenv::parse((string) file_get_contents($path)));
    }

    /**
     * @param  array<string, string>  $values
     */
    public static function write(string $path, array $values): void
    {
        $existing = is_file($path) ? (string) file_get_contents($path) : '';
        AtomicFile::write($path, self::with($existing, $values), 0600);
    }

    /**
     * @param  array<string, string>  $values
     */
    public static function with(string $existing, array $values): string
    {
        $lines = $existing === '' ? [] : (preg_split('/\R/', rtrim($existing, "\r\n")) ?: []);
        foreach ($values as $key => $value) {
            $line = $key.'='.self::quote($value);
            $found = false;
            foreach ($lines as $index => $existingLine) {
                if (preg_match('/^\s*(#\s*)?'.preg_quote($key, '/').'\s*=/', $existingLine) === 1) {
                    $lines[$index] = $line;
                    $found = true;
                    break;
                }
            }
            if (! $found) {
                $lines[] = $line;
            }
        }

        return implode("\n", $lines)."\n";
    }

    private static function quote(string $value): string
    {
        if ($value === '' || preg_match('/^[A-Za-z0-9_.:\/@+-]+$/', $value) === 1) {
            return $value;
        }

        return '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], $value).'"';
    }
}
