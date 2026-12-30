# mcp-suite common

`thevoscache/mcp-suite-common`: the parts every mcp-suite tool shares. Part of the mcp-suite workspace
(`theVosCache/mcp-suite-workspace`, plan in its `docs/packages/plan/packages.md`).

| Part | Class | What |
|---|---|---|
| Tool | `Tool` | Who the tool is: name, display name, `.env` prefix, home folder, release repository and asset. |
| Safe writes | `Support\AtomicFile` | Write through a temporary file and a rename; the temporary file has its final mode before any content (private by default: 0600 files, 0700 folders). |
| Database | `Sqlite\Database` | A private SQLite file for the one process that owns the data: prepared statements, transactions, the schema as numbered steps in code. Needs `ext-pdo_sqlite` in the tool. |
| Log | `Support\LogFile` | A private log file, one line per entry, started again past a maximum size. |
| Secrets | `Secrets\SecretStore` | Secrets encrypted at rest with libsodium in `secrets.json`, the key in `secret.key` (both 0600); `SecretStore::inFolder($home, '<tool>')`. A value is never logged or shown; only the last four characters are listed. |
| Home folder | `Home\ToolHome`, `Home\HomeFolder`, `Home\PharEnvironment` | `~/.<tool>` in the PHAR, `storage/<tool>` in a checkout, `<TOOL>_HOME` overrides; the PHAR reads its `.env` from the home. |
| Version | `Version\Version`, `Version\BuildPlanner`, `build` | Plain semver: `0.4.0` on a clean checkout of that tag, any other build is the next patch as `0.4.1-dev`. |
| Self-update | `Update\SelfUpdater`, `Update\GithubReleaseStrategy`, `Update\GhHttpGet`, `self-update` | The latest GitHub release, SHA-256 checked, only newer; through the `gh` CLI when it is logged in (more requests, private repositories), else without a login; sudo only for the last step; a hook after the swap. |
| Homebrew | `Install\HomebrewCask` | Whether the tool runs from a cask (`running()`), its prefix, token, version and the link in `<prefix>/bin`. There `self-update` changes nothing and names the `brew upgrade --cask` command. |
| Local time | `Time\LocalTime` | Times shown in the user's zone: `<TOOL>_TIMEZONE`, else `TZ`, else `/etc/localtime`, else UTC. Display only. |
| Setup | `Setup\*`, `setup`, `Console\GuardsSetup` | The settings a tool declares, the `.env` in the home (0600), the tool's own step, then `<TOOL>_SETUP_EXECUTED=true`; commands refused until then (`serve:stop` always runs). |

## Use it in a tool

`composer.json` (the repository is private on GitHub; a `path` repository while working on both):

```json
"repositories": [
    {"type": "vcs", "url": "git@github.com:theVosCache/mcp-suite-package-common.git"}
],
"require": {"thevoscache/mcp-suite-common": "^0.6"}
```

The tool's service provider, in `register()`:

```php
$this->app->instance(Tool::class, new Tool('mcp-suite', displayName: 'mcp-suite', repository: 'theVosCache/mcp-suite', asset: 'mcp-suite'));
$this->app->bind(SetupDefinition::class, GatewaySetup::class);   // its settings and its after-setup step
$this->app->bind(AfterUpdate::class, StopServiceAfterUpdate::class); // optional
```

`bootstrap/app.php`, before `return $app;`:

```php
PharEnvironment::apply($app, new Tool('mcp-suite'));
$app->singleton(Illuminate\Contracts\Console\Kernel::class, App\Console\Kernel::class); // a Kernel that `use GuardsSetup;`
```

`config/commands.php`: remove Laravel Zero's own `self-update` (`LaravelZero\Framework\Components\Updater\SelfUpdateCommand`)
from the list, so the package's command is the one that runs.

`config/app.php`: Laravel Zero does not discover package providers, so list it:
`TheVosCache\McpSuite\Common\CommonServiceProvider::class` (a full Laravel app discovers it through
`extra.laravel.providers`). It does nothing until the tool binds its `Tool`; then it gives `HomeFolder`, sets the
display zone, and registers `build`, `setup` and (with a repository and asset) `self-update` (also `selfupdate`).

`build` takes the version from git and keeps nothing itself, so a tool can ignore the whole `/builds/` folder and CI has
nothing to commit after a release. Two local builds between the same releases have the same version. A version with a
build number (`0.4.0+2026.12.16.3`, from builds with common 0.4 or older) is still read, and the number is ignored when
versions are compared, so `self-update` goes from such a build to a plain release.

## Develop

```bash
composer install
./vendor/bin/pest
./vendor/bin/pint
```

Tests run on PHP 8.3, 8.4, 8.5 and 8.6 (CI); `composer.json` pins the platform to 8.3.0, so the lock file only holds
packages that run on 8.3.

## License

MIT, see [LICENSE](LICENSE).
