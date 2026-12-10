# laranail/env-kit

[![Tests](https://github.com/laranail/env-kit/actions/workflows/ci.yml/badge.svg)](https://github.com/laranail/env-kit/actions/workflows/ci.yml)
[![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)

`laranail/env-kit` is not published to Packagist, so there is no registry-version badge to show: see [Install](#install).

> A view-less Laravel engine for reading and **safely editing** `.env` files — one transactional, atomic, guarded, audited commit path behind a programmatic API, a CLI, and an interactive TUI.

PHP `^8.4.1` on Laravel `^13`. It is the engine of the **EnvKit** family; the [`env-kit-webui`](https://opensource.simtabi.com/documentation/laranail/env-kit-webui/) companion drives it for the web.

## Install

```bash
composer require laranail/env-kit
```

```php
use Simtabi\Laranail\EnvKit\Headless\Facades\EnvKit;

EnvKit::set('MAIL_HOST', 'smtp.acme.test');   // atomic · backed-up · audited
$debug = EnvKit::getBool('APP_DEBUG', false);  // typed read
```

## Quick start guide and usage

### Getting started

The service provider and facade register themselves through package discovery, and EnvKit edits
your application's `.env` out of the box. Optionally:

1. Publish the config to change the defaults (writes `config/laranail/env-kit.php`):
   `php artisan vendor:publish --tag=laranail::env-kit-config`.
2. Point it at another file with the `ENV_KIT_PATH` variable.
3. Verify against the current `.env`: `php artisan laranail::env-kit.doctor`.

### Usage

```php
use Simtabi\Laranail\EnvKit\Headless\Facades\EnvKit;

EnvKit::set('MAIL_HOST', 'smtp.acme.test');    // atomic, backed up, audited

EnvKit::get('MAIL_HOST');                      // "smtp.acme.test"
EnvKit::getBool('APP_DEBUG', false);           // true / 1 / yes / on → true
```

Target another file per call:

```php
EnvKit::file(base_path('.env.staging'))->set('APP_ENV', 'staging');
EnvKit::on('testing')->get('DB_DATABASE'); // → .env.testing alongside the base file
```

The full walkthrough is in [Getting started](docs/getting-started.md); everything else is in the
[documentation index](#documentation).

## <a name="documentation"></a>Documentation

The hosted docs live at <https://opensource.simtabi.com/documentation/laranail/env-kit/>.

### Guides

- [Installation](docs/installation.md) — requirements, Composer repositories and the publish tag.
- [Getting started](docs/getting-started.md) — the cautious defaults, a first read and write, and the three commands to run before you trust it.
- [Configuration](docs/configuration.md) — every key in `config/laranail/env-kit.php`.
- [Architecture](docs/architecture.md) — the document model, atomic writes, and what round-trips byte for byte.
- [Authorization](docs/authorization.md) — the gate abilities and the guard policy over keys.
- [Events](docs/events.md) — what is dispatched, and when.
- [Notifications](docs/notifications.md) — who is told about a write, and how to switch it off.
- [Extending](docs/extending.md) — write observers, doctor rules and custom drivers.
- [Comparison](docs/comparison.md) — the 26 alternatives measured, and when one of them is the better dependency.
- [Release](docs/release.md) — versioning, tags and how a release is cut.

### Reference

- [Programmatic API](docs/tools/programmatic-api.md) — the full method surface, sessions and the document model.
- [CLI](docs/tools/cli.md) — all 23 commands.
- [TUI](docs/tools/tui.md) — the interactive editor.
- [Doctor](docs/tools/doctor.md) — every check, what it reads and what it refuses to change.
- [Schema](docs/tools/schema.md) — declaring types and rules for keys, and validating against them.
- [Encryption](docs/tools/encryption.md) — per-value encryption at rest, and the two value commands.
- [Audit events](docs/tools/audit-events.md) — the JSON-lines log, its fields and its redaction.
- [Import and export](docs/tools/import-export.md) — json, csv, dotenv and yaml.

### Recipes

- [Keep a comment on a key](docs/recipes/keep-a-comment-on-a-key.md) — what survives a write, and what does not.
- [Store a multiline value](docs/recipes/store-a-multiline-value.md) — PEM keys and JSON blobs, and the stray-quote rule.
- [Edit another environment file](docs/recipes/edit-another-environment-file.md) — `file()`, `on()` and `ENV_KIT_PATH`.
- [Rotate a secret](docs/recipes/rotate-a-secret.md) — keeping the value out of shell history, and why omitting it blanks the key.

## Contributing & security

Issues and PRs are welcome — see [CONTRIBUTING.md](CONTRIBUTING.md); general questions go to
opensource@simtabi.com. Report vulnerabilities per [SECURITY.md](SECURITY.md)
(security@simtabi.com); participation follows the [Code of Conduct](CODE_OF_CONDUCT.md).

## License

MIT © Simtabi LLC. See [LICENSE](LICENSE).
