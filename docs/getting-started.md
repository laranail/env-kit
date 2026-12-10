# Getting started

From a fresh install to a first safe write: what EnvKit does without configuration, what it refuses
to do, and the three commands worth running before you trust it with a real `.env`.

## What you get without configuring anything

The service provider and facade register themselves through package discovery, so after
`composer require laranail/env-kit` the package already edits your application's `.env`. Four
defaults matter more than the rest, and all four are deliberately cautious:

| Default | Effect |
|---|---|
| `auto_backup` is `true` | A timestamped copy is written to `storage/env-kit/backups` before every write |
| `protect_production` is `true` | Writes are refused when the application is in production, unless the call says `->allowProduction()` |
| `protected_keys` is `['APP_KEY', 'DB_PASSWORD']` | Never writable, by any surface |
| `hidden_keys` is `['APP_KEY', '*_PASSWORD', '*_SECRET', '*_TOKEN']` | Masked in listings and in the audit log |

So the first write is already backed up, and the two keys most likely to break an application are
already out of reach. Widening either list is a decision you make on purpose, in
[Configuration](configuration.md).

## Read a value

```php
use Simtabi\Laranail\EnvKit\Headless\Facades\EnvKit;

EnvKit::get('MAIL_HOST');            // the raw value at rest, as a string
EnvKit::getBool('APP_DEBUG', false); // true / 1 / yes / on → true
EnvKit::has('MAIL_HOST');            // false for a key that is absent
```

`get()` returns the value **as it is stored**. A value written as `"${APP_NAME}"` comes back with the
`${APP_NAME}` still in it; `EnvKit::interpolated('MAIL_FROM_NAME')` resolves the reference instead.
That split is on purpose — an editor must be able to show you what is in the file.

## Write a value

```php
EnvKit::set('MAIL_HOST', 'smtp.acme.test');
```

One call does rather more than a file write: it takes a backup, writes to a temporary file, flushes
it, renames it over the original, re-parses the result and rolls back if the re-parse disagrees. A
key's inline `# comment` and the file's own blank lines, quoting, BOM and line endings survive.

With `auto_commit` set to `false`, `set()`, `forget()` and `rename()` stage onto an implicit session
instead, and nothing reaches disk until `EnvKit::save()`.

## Work on another file

```php
EnvKit::file(base_path('.env.staging'))->set('APP_ENV', 'staging');
EnvKit::on('testing')->get('DB_DATABASE'); // .env.testing, beside the base file
```

`ENV_KIT_PATH` moves the default target for the whole application.

## Three commands before you trust it

```bash
php artisan laranail::env-kit.doctor     # parse, permissions, protected keys, schema
php artisan laranail::env-kit.list       # every key, secrets masked
php artisan laranail::env-kit.backups    # what it has already saved for you
```

`doctor` is the one to run first: it reads the real file and reports what it cannot parse, what is
world-readable and what your schema rejects, without changing anything.

## Where to go next

- [Installation](installation.md) — requirements, the Composer repositories and the publish tag.
- [Configuration](configuration.md) — every key in `config/laranail/env-kit.php`.
- [Programmatic API](tools/programmatic-api.md) — the full method surface, sessions and documents.
- [CLI](tools/cli.md) — all 23 commands.
- [Architecture](architecture.md) — why writes are shaped this way, and what round-trips.
- [Recipes](../README.md#documentation) — short, task-shaped answers.

---

[← Docs index](../README.md#documentation)
