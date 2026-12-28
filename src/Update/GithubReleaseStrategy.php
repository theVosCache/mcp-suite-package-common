<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Update;

use Humbug\SelfUpdate\Strategy\StrategyInterface;
use Humbug\SelfUpdate\Updater;
use RuntimeException;
use TheVosCache\McpSuite\Common\Tool;
use TheVosCache\McpSuite\Common\Version\Version;

/**
 * Where a tool's self-update gets a new PHAR: the latest release of the tool's GitHub repository, its asset. Only a
 * newer version is offered (by semver, the build number ignored), so a build is never replaced by an older release,
 * and a dev build gives way to the release of its version. A local version that is not semver (an old date build
 * such as 2026.12.14.3) is never replaced. The download must match the SHA-256 digest GitHub gives for the asset.
 */
final class GithubReleaseStrategy implements StrategyInterface
{
    private ?string $localVersion = null;

    private ?string $assetUrl = null;

    private ?string $assetApiUrl = null;

    private ?string $digest = null;

    private ?string $latest = null;

    public function __construct(private readonly Tool $tool, private readonly HttpGet $http) {}

    public function setCurrentLocalVersion(string $version): void
    {
        $this->localVersion = $version;
    }

    public function getCurrentLocalVersion(Updater $updater): ?string
    {
        return $this->localVersion;
    }

    /**
     * The version to update to: the latest release when it is newer than this one, else this one (nothing to do).
     * Null when the repository has no release.
     */
    public function getCurrentRemoteVersion(Updater $updater): ?string
    {
        $repository = (string) $this->tool->repository;
        $release = json_decode($this->http->get("https://api.github.com/repos/{$repository}/releases/latest", json: true), true);
        if (! is_array($release) || ! isset($release['tag_name'])) {
            return null;
        }

        $remote = Version::tryParse((string) $release['tag_name']);
        $this->latest = $remote === null ? ltrim((string) $release['tag_name'], 'v') : (string) $remote;
        if ($remote === null || ! $this->isNewer($remote)) {
            return $this->localVersion;
        }

        $asset = (string) $this->tool->asset;
        foreach ($release['assets'] ?? [] as $candidate) {
            if (($candidate['name'] ?? null) === $asset) {
                $this->assetUrl = (string) $candidate['browser_download_url'];
                $this->assetApiUrl = isset($candidate['url']) ? (string) $candidate['url'] : null;
                $this->digest = isset($candidate['digest']) ? (string) $candidate['digest'] : null;

                return (string) $remote;
            }
        }

        throw new RuntimeException("Release {$release['tag_name']} of {$repository} has no file '{$asset}' to update to.");
    }

    /**
     * The latest release's version, once getCurrentRemoteVersion() asked GitHub; null when there is none.
     */
    public function latestRelease(): ?string
    {
        return $this->latest;
    }

    public function download(Updater $updater): void
    {
        if ($this->assetUrl === null) {
            throw new RuntimeException('There is no release to download; look for one first.');
        }
        if ($this->digest === null || ! str_starts_with($this->digest, 'sha256:')) {
            throw new RuntimeException('GitHub gave no SHA-256 digest for the release file, so it cannot be checked. Nothing was changed.');
        }

        $phar = $this->http instanceof ReleaseHttpGet
            ? $this->http->download($this->assetUrl, $this->assetApiUrl)
            : $this->http->get($this->assetUrl);
        if (! hash_equals(substr($this->digest, 7), hash('sha256', $phar))) {
            throw new RuntimeException('The downloaded file does not match the SHA-256 digest of the release. Nothing was changed.');
        }

        file_put_contents($updater->getTempPharFile(), $phar);
    }

    private function isNewer(Version $remote): bool
    {
        if ($this->localVersion === null) {
            return true;
        }

        $local = Version::tryParse($this->localVersion);

        return $local !== null && $remote->isNewerThan($local);
    }
}
