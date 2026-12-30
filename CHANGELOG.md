# Changelog

All notable changes to this package. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/);
versions follow [semantic versioning](https://semver.org/).

## [Unreleased]

## [0.6.0] - 2026-12-30

### Added
- `Install\HomebrewCask`: whether the tool runs from a Homebrew cask (`<prefix>/Caskroom/<token>/<version>/`, with
  Homebrew's receipt), with the prefix, the token, the version and the link in `<prefix>/bin`.
- `serve:stop` runs before `setup` too: Homebrew runs it before it removes a version.
- The tests run on PHP 8.6 too.

### Changed
- `self-update` of a tool that Homebrew installed changes nothing. It fails with
  `Installed with Homebrew. Update with: brew upgrade --cask <token>`. Elsewhere it works as before.
- The license is MIT, see `LICENSE`. It was `proprietary`.

### What a tool must change
- Require `"thevoscache/mcp-suite-common": "^0.6"`: `^0.5` does not take this version.

## [0.5.0] - 2026-12-29

### Changed
- `build` gives plain versions, without a build number: `0.4.0` on a clean checkout of that version tag, any other build
  the next patch as `0.4.1-dev`. It no longer reads or writes `builds/.build-number`.
- `BuildPlanner::version()` takes only the latest tag, the exact tag and whether the checkout is clean.
- `Version` still reads a version with a build number (`0.4.0+2026.12.16.3`) and ignores the number when it compares, so
  installed tools and older releases keep working with `self-update`.

### Removed
- `Version\BuildNumber`, `Version::withBuild()` (`withoutBuild()` gives a version without its number) and the
  `mcp-suite-common.builds_path` binding.

### What a tool must change
- Require `"thevoscache/mcp-suite-common": "^0.5"`: `^0.4` does not take this version.
- Remove the step in `release.yml` that commits the build number to master, together with the file: without
  `builds/.build-number` that step fails.
- Remove the file `builds/.build-number`, and its exception `!/builds/.build-number` in `.gitignore` (`/builds/` is enough).

## [0.4.0] - 2026-12-28

### Added
- `self-update` goes through the `gh` CLI first, when it is installed and logged in: GitHub then allows 5,000 requests an
  hour instead of 60 per IP address, and the releases of a private repository are found too. It takes the login of the
  repository's owner when `gh` has it, else the active one. Without `gh`, without a login, or when a `gh` call fails, it
  works as before; when that fails as well, the message gives both reasons. `gh` never asks anything, and the token only
  goes in the environment of the `gh` process. A tool has nothing to configure.
- `Update\ReleaseHttpGet`, an `HttpGet` that also gets the address of a release file in GitHub's API. `HttpGet` itself did
  not change: a tool that binds its own keeps working, with the browser address as before.

### Changed
- The default `HttpGet` is `Update\GhHttpGet`, around the `Update\StreamHttpGet` of before.
- When GitHub's limit for requests without a login is reached, the message says until when, and that `gh auth login` avoids
  it.
- When GitHub shows no release, the message also says what to do when the repository is private.

## [0.3.0] - 2026-12-24

### Added
- `Sqlite\Database`: a tool's private SQLite database, with rows as arrays, transactions and the schema as numbered steps
  in code (`migrate()`). A database made by a newer version is left alone (`DatabaseTooNew`). A tool that uses it requires
  the `pdo_sqlite` extension itself.
- `Support\LogFile`: a tool's private log file, one line per entry, started again past a maximum size; `tail()` and
  `tailOf()` read the last lines.

## [0.2.0] - 2026-12-16

### Added
- `Secrets\SecretStore`: a tool's secrets in `secrets.json`, each value encrypted with libsodium
  XChaCha20-Poly1305 (its name as additional data), the key in `secret.key` (0600), made by the first secret and
  never made over secrets that need an older key. `set`, `get`, `has`, `forget`, `names`, `list` (names, when set,
  the last four characters only), `wipe`; `SecretStore::inFolder()` for a home folder. Moved here from the gateway.
- Requires the `sodium` extension.

## [0.1.3] - 2026-12-16

### Added
- `selfupdate`, without the dash, runs `self-update` too (and is allowed before setup).

## [0.1.2] - 2026-12-16

### Fixed
- In a built PHAR, `self-update` was missing: Laravel Zero's updater registered its own command of that name after
  the package's, and the tool's `config/commands.php` then removed that one. The package now adds its command after
  every provider has booted.

## [0.1.1] - 2026-12-16

### Fixed
- `build` numbers a build by the user's local date instead of the UTC date (just after midnight it used yesterday).

### Changed
- README: Laravel Zero does not discover package providers; a tool lists `CommonServiceProvider` in `config/app.php`.

## [0.1.0] - 2026-12-16

### Added
- `Tool`: name, display name, `.env` prefix, home folder, release repository and asset.
- `AtomicFile`: safe writes, the final mode set before any content; private by default.
- The home folder (`ToolHome`, `HomeFolder`, `PharEnvironment`).
- Versions with a build number (`Version`, `BuildNumber`, `BuildPlanner`) and the `build` command.
- Self-update from GitHub releases (`SelfUpdater`, `GithubReleaseStrategy`, the `self-update` command).
- `LocalTime` with the zone from `<TOOL>_TIMEZONE`.
- The setup flow (`Setting`, `SetupDefinition`, `EnvFile`, `SetupGuard`, `GuardsSetup`, the `setup` command).

[Unreleased]: https://github.com/theVosCache/mcp-suite-package-common/compare/0.5.0...HEAD
[0.5.0]: https://github.com/theVosCache/mcp-suite-package-common/compare/0.4.0...0.5.0
[0.4.0]: https://github.com/theVosCache/mcp-suite-package-common/compare/0.3.0...0.4.0
[0.3.0]: https://github.com/theVosCache/mcp-suite-package-common/compare/0.2.0...0.3.0
[0.2.0]: https://github.com/theVosCache/mcp-suite-package-common/compare/0.1.3...0.2.0
[0.1.3]: https://github.com/theVosCache/mcp-suite-package-common/compare/0.1.2...0.1.3
[0.1.2]: https://github.com/theVosCache/mcp-suite-package-common/compare/0.1.1...0.1.2
[0.1.1]: https://github.com/theVosCache/mcp-suite-package-common/compare/0.1.0...0.1.1
[0.1.0]: https://github.com/theVosCache/mcp-suite-package-common/releases/tag/0.1.0
