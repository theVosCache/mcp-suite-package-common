# CLAUDE.md

## What this is
`thevoscache/mcp-suite-common`, the common package of the mcp-suite (`../../`, the workspace repository
`theVosCache/mcp-suite-workspace`). Its plan is `../../docs/packages/plan/packages.md` and its build plan
`../../docs/packages/build_plan/packages/phase-1-common.md`. The suite's rules are in `../../docs/code_standards.md`.

## Working rules (from the user)
- Commit and push only when asked. Conventional Commit messages.
- Short, plain answers. Say what was verified and what was not.
- A package never knows a tool: no tool names, paths or methods in `src/`. Everything tool-specific comes from
  `Tool` or an interface the tool binds.

## Commands
- `./vendor/bin/pest` must pass before anything is reported as done (CI runs it on PHP 8.3, 8.4, 8.5 and 8.6).
- `./vendor/bin/pint` formats; CI runs `pint --test`.

## Conventions
- PHP 8.3 to 8.6: `config.platform.php` is 8.3.0; no 8.4-only language features. `declare(strict_types=1)` in every
  file (a test checks it). `final` classes.
- Built on Illuminate (support, console), not on the Laravel Zero framework, so tests run on Orchestra Testbench.
- Tests: `useTool(new Tool('demo'), [...env])` restarts the app as a demo tool with a temporary home;
  `temporaryFolder()`; `makePhar()` / `runPhar()` for real PHARs; `Tests\Support\FakeHttpGet`. Tests never reach the
  network.
- Releases: move `[Unreleased]` in `CHANGELOG.md` to a version section, commit, tag (`0.2.0`); the release workflow
  publishes it.
