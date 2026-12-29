<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Version;

/**
 * Which version a build gets: on a clean checkout of a version tag that release, else the next patch of the latest
 * tag as a dev pre-release (0.0.1-dev without any tag).
 */
final class BuildPlanner
{
    public static function version(?string $latestTag, ?string $exactTag, bool $clean): Version
    {
        $exact = $exactTag === null ? null : Version::tryParse($exactTag);
        if ($exact !== null && $clean) {
            return $exact->withoutBuild();
        }

        $latest = ($latestTag === null ? null : Version::tryParse($latestTag)) ?? new Version(0, 0, 0);

        return $latest->nextDev();
    }
}
