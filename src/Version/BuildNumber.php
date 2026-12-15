<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Version;

use DateTimeInterface;

/**
 * The build number by the date rule: `YYYY.MM.DD.V`, today's date, and `V` one higher than the last build of the same
 * day (else 1).
 */
final class BuildNumber
{
    public static function next(?string $last, DateTimeInterface $today): string
    {
        $date = $today->format('Y.m.d');

        if ($last !== null && preg_match('/^(\d{4}\.\d{2}\.\d{2})\.(\d+)$/', trim($last), $match) === 1 && $match[1] === $date) {
            return $date.'.'.((int) $match[2] + 1);
        }

        return $date.'.1';
    }
}
