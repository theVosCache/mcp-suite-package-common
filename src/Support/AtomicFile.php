<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Support;

use Closure;
use RuntimeException;

/**
 * Writes files so that a reader, or a crash halfway, never sees half a file: the content goes into a temporary file
 * in the same folder, which then replaces the real one in one rename. The temporary file has its final mode before
 * any content is in it, so a private file is never readable by others, not even for a moment.
 *
 * Private by default (files 0600, folders 0700); ask for 0644 where others should read the file (a launchd plist).
 */
final class AtomicFile
{
    /**
     * @param  (Closure(string): void)|null  $beforeContent  for tests: runs with the temporary file's path once it
     *                                                       exists, before any content is written
     */
    public static function write(string $path, string $contents, int $mode = 0600, ?Closure $beforeContent = null): void
    {
        $folder = dirname($path);
        self::ensureDirectory($folder);

        if (! is_writable($folder)) {
            throw new RuntimeException("Cannot write {$path}: the folder does not take new files.");
        }

        $temporary = $folder.DIRECTORY_SEPARATOR.'.'.basename($path).'.'.bin2hex(random_bytes(4)).'.tmp';

        $umask = umask(0777 & ~$mode);
        try {
            $handle = @fopen($temporary, 'x');
        } finally {
            umask($umask);
        }

        if ($handle === false) {
            throw new RuntimeException("Cannot write {$path}: the folder does not take new files.");
        }

        try {
            if (! @chmod($temporary, $mode)) {
                throw new RuntimeException("Cannot write {$path}: its mode could not be set.");
            }
            if ($beforeContent !== null) {
                $beforeContent($temporary);
            }
            if (@fwrite($handle, $contents) !== strlen($contents) || ! @fflush($handle)) {
                throw new RuntimeException("Cannot write {$path}: the disk did not take all of it.");
            }
            fclose($handle);
            $handle = null;

            if (! @rename($temporary, $path)) {
                throw new RuntimeException("Cannot write {$path}: the new file could not replace the old one.");
            }
        } catch (RuntimeException $exception) {
            if ($handle !== null) {
                fclose($handle);
            }
            @unlink($temporary);

            throw $exception;
        }
    }

    public static function ensureDirectory(string $directory, int $mode = 0700): void
    {
        if (is_dir($directory)) {
            return;
        }

        // Make every missing level ourselves, so each gets the mode asked for (mkdir applies the umask) and no folder
        // that existed before is touched.
        $missing = [];
        for ($folder = $directory; ! is_dir($folder); $folder = dirname($folder)) {
            $missing[] = $folder;
            if (dirname($folder) === $folder) {
                break;
            }
        }

        foreach (array_reverse($missing) as $folder) {
            if (! @mkdir($folder, $mode) && ! is_dir($folder)) {
                throw new RuntimeException("Cannot create the folder {$directory}.");
            }
            @chmod($folder, $mode);
        }
    }

    /**
     * Removes a folder and everything in it. A link inside is removed, never followed.
     */
    public static function deleteDirectory(string $directory): void
    {
        if (! is_dir($directory) || is_link($directory)) {
            return;
        }

        foreach (scandir($directory) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $path = $directory.DIRECTORY_SEPARATOR.$entry;
            if (is_dir($path) && ! is_link($path)) {
                self::deleteDirectory($path);
            } else {
                @unlink($path);
            }
        }

        @rmdir($directory);
    }
}
