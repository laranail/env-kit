# Changelog

All notable changes to `laranail/env-kit` are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- **`docs/comparison.md`**, which banks the 26 competitor checkouts that had been sitting unrecorded
  in `research/_src/`. Measured 2026-12-09 over 567 PHP files, with two controls on every sweep so a
  zero is a reading rather than a broken search.

  Three findings came out of it. **One of the 26 writes the file atomically** — `jobmetric` with
  `rename()` and `LOCK_EX`; the rest, including the whole jackiedo lineage, call
  `file_put_contents($path, $content)`, which truncates and rewrites in place, so an interrupted
  write leaves an application that will not boot. **Five of the 26 are one package**: jackiedo plus
  the `koel`, `vtmdev`, `alezhu` and `encodia` forks share its `buildTextContent()` internals and
  the same four command files, so choosing among them is choosing a maintenance date. And **nothing
  in the field has an audit log, a never-writable key tier or consistent secret masking** — 0, 1 and
  1 package respectively.

  The page also says plainly where env-kit is the wrong dependency: setting one key in a deploy
  script is `imliam/laravel-env-set-command` at 222 lines, keys-under-review is `worksome/envy`, and
  parsing is `vlucas/phpdotenv`, which is already installed.

### Changed

- **`config/env-kit.php`'s `limits.max_key_length` is marked as not enforced.** Measured
  2026-12-09: nothing reads it, and nothing enforces a key length at all. It is left declared with
  the measurement recorded beside it rather than removed; wiring it needs a configurator limit, a
  check on the write path and an exception of its own.

- **`laranail::env-kit.edit` with no terminal failed with `Required.`** With stdin not a
  terminal, laravel/prompts returns each prompt's default instead of asking, and the editor's
  menu has none, so the first `select()` threw `NonInteractiveValidationException: Required.`
  The editor now checks first: under `--no-interaction`, or with no terminal, it writes a
  message naming `laranail::env-kit.set`, `laranail::env-kit.unset` and
  `laranail::env-kit.rename`, changes nothing, and exits `2` (usage). The interactive path is
  unchanged.

- The `--force-production` editor test no longer depends on test order. Switching the app to
  `production` turns off Laravel's fakeable prompt fallback, so run alone (as the mutation job
  can) the editor rendered real prompts with no TTY and `select()` threw
  `NonInteractiveValidationException: Required.` The test now enables the fallback itself.

- **Test credentials are generated at run time.** Secrets and tokens in the tests come from
  `TestCredentials` instead of literals, which secret scanning reported as leaks. A guard test
  fails on any literal left behind. The `laranail/package-tools` floor is now `^0.1.10`, which
  adds a second check: every purpose passed to `TestCredentials` must be a single plain lowercase
  word, because secret scanning reads a compound purpose as the password itself.
- **The editor prompts through `laranail/console` instead of `laravel/prompts`.**
  `laranail::env-kit.edit` imported `select()`, `text()`, `confirm()` and `SelectPrompt` from
  `laravel/prompts` without declaring the package; it arrived only because `laranail/console`
  requires it. The prompts now go through console's `Prompter`, and the can-prompt check is
  console's `Prompter::canPrompt()`, which carries the same rule. Behaviour is unchanged: the
  same prompts, the same answers, and the same exit `2` without a terminal. An architecture test
  fails if `src/` uses `Laravel\Prompts` again.
- **Requires `laranail/console ^0.1.7`**, the first release with `Prompter::canPrompt()`
  (raised from `^0.1`).
- `illuminate/bus` is now declared in `require` at `^13.0`. `src/` imports it, and it was only arriving transitively.
- `composer style` runs the shared Pint config (`@pint`, i.e. `laranail-pint --test`). It ran a
  bare `pint --test`, which ignores `vendor/laranail/package-tools/pint.json` and so checked a
  different rule set from `composer pint`, `composer lint` and CI.

- **Bumped `softprops/action-gh-release` to v3.0.5** in `release.yml`, pinned to the dereferenced
  commit `88b7839` rather than the annotated tag object, folding in laranail/env-kit#35 so the bump
  costs no CI run of its own.

### Fixed

- **Writing a value deleted the `# comment` beside it.** A `Setter` carried no comment, and
  `ValueFormatter::decode()` stripped an inline one from the raw line, so it existed nowhere once
  parsed. An untouched line re-renders from its original bytes, which is why no round-trip test
  caught it: the loss needed a *write*. `Setter` now carries the comment, and
  `EnvDocument::withValue()`, `withExport()` and `renamed()` keep it. Quoting of a changed value is
  still re-derived, so it may differ from the quoting the line had.
- **A value quoted across several physical lines was not read as one value.** The parser split on
  EOL and matched one line at a time, so a PEM key or a JSON blob in `.env` was lost — a regression
  against `jackiedo/dotenv-editor`, which handles it. Such a value is now joined before parsing; a
  `#` line inside one is part of the value, and an opening quote that never closes is left alone so
  a stray quote cannot swallow the rest of the file.
- **`Compat\DotenvEditor` did not list `getEntries()`** in its `@method` docblock, though its own
  prose and `docs/tools/programmatic-api.md` both advertise it. The call always worked through
  `__callStatic`; static analysis and IDEs could not see it.

### Documentation

- **Added `docs/getting-started.md`**, which the docs standard requires and which was missing: the
  four cautious defaults (automatic backup, production guard, `protected_keys`, `hidden_keys`), a
  first read and write, `auto_commit` staging, targeting another file, and the three commands to run
  before trusting it with a real `.env`. The README's quick start pointed at the programmatic API
  page for a walkthrough; it now points here.
- **Added `docs/recipes/`** with four pages: keeping a comment on a key, storing a multiline value,
  editing another environment file, and rotating a secret.
- **The rotate-a-secret recipe records a sharp edge found while writing it.**
  `laranail::env-kit.set KEY` with the value omitted does **not** prompt — the argument is optional
  and defaults to `''`, so it writes an empty string and blanks the key. The page says so, and
  points at `laranail::env-kit.edit` for entering a value without putting it in shell history.
- **The README's `Documentation` section is now grouped `### Guides` / `### Reference` / `###
  Recipes` lists**, as the laranail standard requires, in place of a single hosted-docs link.

## [0.1.0] - 2026-07-11

### Fixed

- **The shipped configuration was inert. Every value fell back to its hardcoded default.**
  The provider registers the block at `laranail.env-kit` (`->name('laranail/env-kit')` plus
  `->hasConfigFile('env-kit')`), but all sixteen read sites asked for the bare `env-kit.*` — including
  the whole-block `$config->get('env-kit', [])` that constructs the `EnvKit` singleton. In an
  application that returned an empty array, so `config/env-kit.php` had no effect on anything.

  Nothing errored, which is why it survived: each read carries its own fallback, and the test suite
  set the bare keys itself, creating the very tree the package was reading.

  Three of the defaults are not cosmetic:

  | Setting | Shipped value | What was actually in effect |
  |---|---|---|
  | `protected_keys` | `['APP_KEY', 'DB_PASSWORD']` — documented *never writable* | `[]` — both writable through the CLI, TUI and WebUI |
  | `hidden_keys` | `['APP_KEY', '*_PASSWORD', '*_SECRET', '*_TOKEN']` | `[]` — `SecretRedactor` masked nothing, so those secrets appeared in listings and in the audit log |
  | `limits.max_value_length` | `32768` | `null` — unbounded, defeating the documented write-size defence |

  `schema` was never seeded and `encryption.driver` was never read, so a consumer-registered cipher
  (`EnvKitManager::extend('vault', …)`) could be selected in config and silently never used.

  **Breaking for anyone who worked around this by setting the bare key.** Configuration now reads
  from `laranail.env-kit.*`; publish the config and move any `config/env-kit.php` overrides under the
  scoped key. Two names are deliberately unchanged because they are different registries, not config:
  the container tags (`env-kit.doctor_rules`, `env-kit.port_formats`, `env-kit.audit_sinks`,
  `env-kit.observers`) and the `env-kit.update` gate ability.

### Added

- `tests/Feature/ConfigContractTest.php` — asserts the package reads configuration at the key it
  registers, that every shipped key resolves, that a shipped protected key is genuinely refused, and
  that no source file reads a bare `env-kit.*` config key again.

Initial public release.

[Unreleased]: https://github.com/laranail/env-kit/compare/v0.1.0...HEAD
