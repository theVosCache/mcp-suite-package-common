<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Install;

use Phar;

/**
 * The Homebrew cask a tool runs from: its file is in `<prefix>/Caskroom/<token>/<version>/` and Homebrew keeps a
 * receipt of the cask. Homebrew updates such a tool, and the folder with the version is gone after an upgrade; only
 * the link in `<prefix>/bin` stays.
 */
final readonly class HomebrewCask
{
    private function __construct(
        public string $prefix,
        public string $token,
        public string $version,
        /** The tool's own file, in the folder of this version. */
        public string $file,
    ) {}

    /**
     * The cask of the running PHAR; null in a checkout and for a PHAR that Homebrew did not install.
     */
    public static function running(): ?self
    {
        return self::fromPath(Phar::running(false));
    }

    public static function fromPath(string $file): ?self
    {
        if (preg_match('#^(/.*?)/Caskroom/([^/]+)/([^/]+)/.+$#', $file, $match) !== 1) {
            return null;
        }
        [, $prefix, $token, $version] = $match;
        if (! is_file("{$prefix}/Caskroom/{$token}/.metadata/INSTALL_RECEIPT.json")) {
            return null;
        }

        return new self($prefix, $token, $version, $file);
    }

    /**
     * The tool's link in `<prefix>/bin`, which points to the new version after an upgrade. Null when there is none, or
     * when it belongs to something else.
     */
    public function link(): ?string
    {
        $link = $this->prefix.'/bin/'.basename($this->file);
        $target = is_link($link) ? realpath($link) : false;
        $folder = realpath("{$this->prefix}/Caskroom/{$this->token}");

        return $target !== false && $folder !== false && str_starts_with($target, $folder.'/') ? $link : null;
    }

    public function updateMessage(): string
    {
        return "Installed with Homebrew. Update with: brew upgrade --cask {$this->token}";
    }
}
