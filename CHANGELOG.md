# Changelog

All notable changes to this package. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/);
versions follow [semantic versioning](https://semver.org/).

## [Unreleased]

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

[Unreleased]: https://github.com/theVosCache/mcp-suite-package-common/compare/0.1.2...HEAD
[0.1.2]: https://github.com/theVosCache/mcp-suite-package-common/compare/0.1.1...0.1.2
[0.1.1]: https://github.com/theVosCache/mcp-suite-package-common/compare/0.1.0...0.1.1
[0.1.0]: https://github.com/theVosCache/mcp-suite-package-common/releases/tag/0.1.0
