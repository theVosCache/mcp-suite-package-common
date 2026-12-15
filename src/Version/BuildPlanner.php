<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Version;

use DateTimeInterface;

/**
 * Which version a build gets: on a clean checkout of a version tag that release, else the next patch of the latest
 * tag as a dev pre-release (0.0.1-dev without any tag); always with the next build number by the date rule.
 */
final class BuildPlanner
{
    public static function version(?string $latestTag, ?string $exactTag, bool $clean, ?string $lastBuild, DateTimeInterface $today): Version
    {
        $build = BuildNumber::next($lastBuild, $today);

        $exact = $exactTag === null ? null : Version::tryParse($exactTag);
        if ($exact !== null && $clean) {
            return $exact->withBuild($build);
        }

        $latest = ($latestTag === null ? null : Version::tryParse($latestTag)) ?? new Version(0, 0, 0);

        return $latest->withBuild(null)->nextDev()->withBuild($build);
    }
}
