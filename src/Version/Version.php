<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Version;

use InvalidArgumentException;
use Stringable;

/**
 * A semantic version (semver 2.0) with an optional pre-release (`-dev`) and build number (`+2026.12.16.3`). The build
 * number records when it was built; semver ignores it when it compares, so two builds of one version are the same
 * version.
 */
final readonly class Version implements Stringable
{
    private const PATTERN = '/^v?(0|[1-9]\d*)\.(0|[1-9]\d*)\.(0|[1-9]\d*)'
        .'(?:-((?:0|[1-9]\d*|\d*[A-Za-z-][0-9A-Za-z-]*)(?:\.(?:0|[1-9]\d*|\d*[A-Za-z-][0-9A-Za-z-]*))*))?'
        .'(?:\+([0-9A-Za-z-]+(?:\.[0-9A-Za-z-]+)*))?$/';

    public function __construct(
        public int $major,
        public int $minor,
        public int $patch,
        public ?string $preRelease = null,
        public ?string $build = null,
    ) {}

    public static function parse(string $text): self
    {
        return self::tryParse($text) ?? throw new InvalidArgumentException("'{$text}' is not a version such as 0.4.0 or 0.4.1-dev+2026.12.16.3.");
    }

    public static function tryParse(string $text): ?self
    {
        if (preg_match(self::PATTERN, trim($text), $match) !== 1) {
            return null;
        }

        return new self(
            (int) $match[1],
            (int) $match[2],
            (int) $match[3],
            ($match[4] ?? '') === '' ? null : $match[4],
            ($match[5] ?? '') === '' ? null : $match[5],
        );
    }

    public function core(): string
    {
        return "{$this->major}.{$this->minor}.{$this->patch}";
    }

    /**
     * A release has no pre-release part (a build number is allowed).
     */
    public function isRelease(): bool
    {
        return $this->preRelease === null;
    }

    public function isNewerThan(self $other): bool
    {
        return $this->compare($other) > 0;
    }

    public function sameVersionAs(self $other): bool
    {
        return $this->compare($other) === 0;
    }

    /**
     * Semver precedence: -1, 0 or 1. The build number does not count.
     */
    public function compare(self $other): int
    {
        foreach (['major', 'minor', 'patch'] as $part) {
            if ($this->{$part} !== $other->{$part}) {
                return $this->{$part} <=> $other->{$part};
            }
        }

        if ($this->preRelease === $other->preRelease) {
            return 0;
        }
        if ($this->preRelease === null) {
            return 1;
        }
        if ($other->preRelease === null) {
            return -1;
        }

        $mine = explode('.', $this->preRelease);
        $theirs = explode('.', $other->preRelease);
        foreach ($mine as $index => $identifier) {
            if (! array_key_exists($index, $theirs)) {
                return 1;
            }
            $result = self::compareIdentifiers($identifier, $theirs[$index]);
            if ($result !== 0) {
                return $result;
            }
        }

        return count($mine) < count($theirs) ? -1 : 0;
    }

    public function withBuild(?string $build): self
    {
        return new self($this->major, $this->minor, $this->patch, $this->preRelease, $build);
    }

    /**
     * The version a build between releases gets: the next patch, as a dev pre-release (`0.4.0` → `0.4.1-dev`).
     */
    public function nextDev(): self
    {
        return new self($this->major, $this->minor, $this->patch + 1, 'dev');
    }

    /**
     * For people: `0.4.0 (build 2026.12.16.3)`.
     */
    public function display(): string
    {
        $version = $this->core().($this->preRelease !== null ? "-{$this->preRelease}" : '');

        return $this->build === null ? $version : "{$version} (build {$this->build})";
    }

    public function __toString(): string
    {
        return $this->core()
            .($this->preRelease !== null ? "-{$this->preRelease}" : '')
            .($this->build !== null ? "+{$this->build}" : '');
    }

    private static function compareIdentifiers(string $a, string $b): int
    {
        $aNumeric = ctype_digit($a);
        $bNumeric = ctype_digit($b);

        return match (true) {
            $aNumeric && $bNumeric => (int) $a <=> (int) $b,
            $aNumeric => -1,
            $bNumeric => 1,
            default => strcmp($a, $b) <=> 0,
        };
    }
}
