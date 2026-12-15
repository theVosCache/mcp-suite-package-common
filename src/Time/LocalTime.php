<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Time;

use DateTimeInterface;
use DateTimeZone;
use Illuminate\Support\Carbon;

/**
 * Clock times as the user reads them. PHP runs in UTC and stored times stay UTC; a time shown on screen is turned
 * into the user's zone first: the tool's `<TOOL>_TIMEZONE` setting, else `TZ`, else the zone `/etc/localtime` points
 * to, else UTC. Display only: Laravel's `app.timezone` is never changed.
 */
final class LocalTime
{
    private static ?string $configured = null;

    private static ?DateTimeZone $zone = null;

    /**
     * The zone from the tool's settings (null: none set). The service provider calls this at boot.
     */
    public static function configure(?string $zone): void
    {
        self::$configured = $zone === null || trim($zone) === '' ? null : trim($zone);
        self::$zone = null;
    }

    public static function format(DateTimeInterface $moment, string $format = 'H:i:s'): string
    {
        return Carbon::instance($moment)->setTimezone(self::zone())->format($format);
    }

    /**
     * A moment as ISO 8601 in the user's zone, with its offset (`2026-12-16T10:30:00+01:00`).
     */
    public static function iso(DateTimeInterface $moment): string
    {
        return Carbon::instance($moment)->setTimezone(self::zone())->toIso8601String();
    }

    public static function zone(): DateTimeZone
    {
        return self::$zone ??= new DateTimeZone(self::detect(
            self::$configured,
            getenv('TZ') ?: null,
            @readlink('/etc/localtime') ?: null,
        ));
    }

    /**
     * The first zone PHP knows of: the setting, `TZ`, the `/etc/localtime` link (`…/zoneinfo/Europe/Amsterdam`); else
     * UTC.
     */
    public static function detect(?string $setting, ?string $tz, ?string $localtimeLink): string
    {
        $candidates = [(string) $setting, ltrim((string) $tz, ':')];
        if ($localtimeLink !== null && preg_match('#zoneinfo/(.+)$#', $localtimeLink, $match) === 1) {
            $candidates[] = $match[1];
        }

        foreach ($candidates as $name) {
            if ($name !== '' && self::known($name)) {
                return $name;
            }
        }

        return 'UTC';
    }

    /**
     * A plain sentence when the setting names a zone PHP does not know; null when it is fine or not set.
     */
    public static function problem(?string $setting): ?string
    {
        if ($setting === null || trim($setting) === '' || self::known(trim($setting))) {
            return null;
        }

        return "'{$setting}' is not a time zone PHP knows (such as Europe/Amsterdam); the computer's zone is used instead.";
    }

    /**
     * For tests: use this zone.
     */
    public static function use(?string $zone): void
    {
        self::$zone = $zone === null ? null : new DateTimeZone($zone);
    }

    /**
     * For tests: forget the setting and the zone.
     */
    public static function reset(): void
    {
        self::$configured = null;
        self::$zone = null;
    }

    private static function known(string $name): bool
    {
        return in_array($name, DateTimeZone::listIdentifiers(), true) || $name === 'UTC';
    }
}
