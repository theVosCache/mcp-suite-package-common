# Changelog

All notable changes to this package. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/);
versions follow [semantic versioning](https://semver.org/).

## [Unreleased]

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

[Unreleased]: https://github.com/theVosCache/mcp-suite-package-common/compare/0.2.0...HEAD
[0.2.0]: https://github.com/theVosCache/mcp-suite-package-common/compare/0.1.3...0.2.0
[0.1.3]: https://github.com/theVosCache/mcp-suite-package-common/compare/0.1.2...0.1.3
[0.1.2]: https://github.com/theVosCache/mcp-suite-package-common/compare/0.1.1...0.1.2
[0.1.1]: https://github.com/theVosCache/mcp-suite-package-common/compare/0.1.0...0.1.1
[0.1.0]: https://github.com/theVosCache/mcp-suite-package-common/releases/tag/0.1.0
