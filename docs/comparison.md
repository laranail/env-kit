# Comparison

What else exists for editing a Laravel `.env`, what each one is for, and where env-kit is the wrong
choice. Everything below was measured on **2026-12-09** against 26 packages cloned into
`research/_src/` (gitignored, 13 MB, each its own checkout), over **567 PHP files**. Two controls ran
with every sweep: a pattern that cannot exist returned 0 files, and the word `function` returned 422,
so a zero below is a reading rather than a broken search.

A grep is a candidate, not a finding, so the claim this page actually rests on — how each package
writes the file — was read in the source instead.

## The field, by what each one is

**Editors with a buffer API** — load the file, mutate entries, save.
`jackiedo/dotenv-editor`, `koel/dotenv-editor`, `vtmdev/dotenv-editor`, `alezhu/dotenv-editor`,
`encodia/laravel-dotenv-editor`, `brotzka/laravel-dotenv-editor`, `cranux/laravel-dotenv-editor`,
`geo-sot/laravel-env-editor`, `jobmetric/laravel-env-modifier`, `msztorc/laravel-env`,
`sven/flex-env`.

**One job, one command** — set a key, or sync against the example file.
`imliam/laravel-env-set-command` (222 lines), `dacoto/laravel-env-set`,
`amdadulhaq/env-editor-laravel`, `fadllabanie/env-editor`, `dipesh79/laravel-env-manager`,
`jtant/laravel-env-sync`, `tamer-dev/laravel-env-cli`.

**A panel in an admin framework.** `geo-sot/filament-env-editor`,
`joaopaulolndev/filament-edit-env`, `joaopaulolndev/filament-general-settings`,
`outl1ne/nova-settings`, `marianvlad/nova-env-card`.

**Not env editors at all**, but in the same conversation. `vlucas/phpdotenv` is the parser Laravel
itself uses and writes nothing; `leocavalcante/redact-sensitive` redacts values and touches no file;
`worksome/envy` reconciles a committed list of keys with the file.

### Five of them are one package

`jackiedo/dotenv-editor` and four forks — `koel`, `vtmdev`, `alezhu`, `encodia` — share its
`buildTextContent()` internals and the same four command files. Measured by signature, not by
reputation. So the apparent choice among five editors is a choice of which fork of one 2023 codebase
to depend on, and the differences between them are maintenance dates rather than design.

## Maintenance and size, measured

| Package | PHP constraint | Last commit | src lines |
|---|---|---|---|
| `amdadulhaq/env-editor-laravel` | `^8.2\|^8.3\|^8.4\|^8.5` | 2026-03-22 | 231 |
| `imliam/laravel-env-set-command` | `^8.3` | 2026-05-09 | 222 |
| `joaopaulolndev/filament-general-settings` | `^8.1` | 2026-06-21 | 1,299 |
| `joaopaulolndev/filament-edit-env` | `^8.2` | 2026-04-23 | 181 |
| `geo-sot/filament-env-editor` | `^8.2` | 2026-03-26 | 932 |
| `geo-sot/laravel-env-editor` | `>=8.1` | 2026-03-26 | 970 |
| `msztorc/laravel-env` | `^7.3 … ^8.4` | 2026-04-07 | 738 |
| `jobmetric/laravel-env-modifier` | `>=8.0.1` | 2026-03-18 | 1,024 |
| `koel/dotenv-editor` | — | 2026-03-18 | 2,868 |
| `worksome/envy` | `^8.4` | 2026-03-02 | 1,716 |
| `dacoto/laravel-env-set` | `^8.2` | 2026-03-01 | 883 |
| `vlucas/phpdotenv` | `^7.2.5 \|\| ^8.0` | 2025-12-27 | 3,261 |
| `alezhu/dotenv-editor` | — | 2025-10-23 | 3,299 |
| `outl1ne/nova-settings` | `>=8.1` | 2025-09-01 | 1,033 |
| `fadllabanie/env-editor` | `^8.0` | 2024-10-12 | 291 |
| `leocavalcante/redact-sensitive` | `>=8.1` | 2024-10-01 | 131 |
| `dipesh79/laravel-env-manager` | — | 2024-07-14 | 697 |
| `encodia/laravel-dotenv-editor` | — | 2024-05-01 | 3,104 |
| `sven/flex-env` | `^8.0` | 2023-08-11 | 465 |
| `tamer-dev/laravel-env-cli` | `^7.1\|^8.0\|^8.1` | 2023-04-14 | 596 |
| `jackiedo/dotenv-editor` | — | 2023-02-19 | 3,103 |
| `vtmdev/dotenv-editor` | — | 2023-02-18 | 3,227 |
| `brotzka/laravel-dotenv-editor` | `>=5.5.9` | 2023-01-29 | 1,017 |
| `cranux/laravel-dotenv-editor` | `>=7.2.0` | 2020-01-31 | 1,022 |
| `jtant/laravel-env-sync` | `>=7.2.5` | 2020-03-04 | 597 |
| `marianvlad/nova-env-card` | `>=7.1.0` | 2018-08-26 | 132 |

**Nine declare no PHP constraint at all**, which is not a small thing: Composer will install them
against any PHP, and the first incompatibility shows up at run time.

## Where env-kit actually differs

### The write

**One of the 26 writes the file atomically.** `jobmetric/laravel-env-modifier` uses `rename()` and
`LOCK_EX`. The other twenty-five, the five-package jackiedo lineage included, call
`file_put_contents($path, $content)` — read in the source, not grepped:

```php
file_put_contents($filePath, $this->buildTextContent());   // jackiedo, koel, vtmdev, alezhu, encodia
file_put_contents($this->env, $newArray);                  // brotzka
```

That truncates the file and writes over it. A crash, a full disk or a concurrent write mid-call
leaves a half-written `.env`, and a half-written `.env` is an application that will not boot. env-kit
writes to a temp file in the same directory, `flock`s it, `fsync`s it and `rename`s it into place,
then re-parses what landed and rolls back if it does not match.

This is the difference worth caring about. Everything below it is a feature; this one is whether the
file survives.

### What nothing in the field has

Measured across all 26, in non-test source files:

| | packages mentioning it |
|---|---|
| A never-writable key tier | **1** (`jobmetric`) |
| Masking or redaction of secret-shaped values | **1** (`leocavalcante/redact-sensitive`, which is a redaction library) |
| An audit log | **0** |
| Per-value encryption | 2, and one is a settings package |

So no `.env` editor in the field refuses to write `APP_KEY`, masks `DB_PASSWORD` in its own listing
output, or records who changed what. env-kit does all three, and treats them as the point rather
than as extras: `protected_keys` is enforced on every surface, `hidden_keys` masks consistently
across the CLI, the API and the web panel, and every mutation appends a JSON line to an audit log.

### Multiline values

Seven of the 26 mention multiline handling; the jackiedo lineage genuinely implements it with a
character-state machine. env-kit reads a quoted value spanning physical lines as one value, and
keeps an inline `#` comment on a key it rewrites — a thing the lineage does and most of the rest
silently drop.

## When to use something else

This page would be dishonest without this section. env-kit is 137 source files; several of these
alternatives are under 300 lines and are the better dependency:

- **You need to set one key in a deploy script.** `imliam/laravel-env-set-command` is 222 lines and
  does exactly that. Installing env-kit for it is a poor trade.
- **You want a Filament page and nothing else.** `geo-sot/filament-env-editor` is purpose-built.
  env-kit has a Filament adapter, but it arrives with an engine behind it.
- **You want the keys themselves under review.** `worksome/envy` reconciles a committed list against
  the file, which is a different idea from editing and a good one.
- **You only need to parse.** `vlucas/phpdotenv` is what Laravel already uses, and it is in your
  application whether you want it or not.

Reach for env-kit when the file is edited by people or by automation in an environment where a
corrupted `.env` or an unlogged credential change is a real cost — and not for the convenience of
`env:set`.

## Coming from `jackiedo/dotenv-editor`

env-kit ships jackiedo's method names as aliases, plus a `DotenvEditor` compatibility facade over the
same container binding, so most call sites move unchanged. The alias list and the methods that have
no equivalent yet are in [the programmatic API](tools/programmatic-api.md).

Four differences are worth knowing before the swap:

- **`setKey($key, $value, $comment, $export)` takes two arguments here**, not four. The comment and
  export flags go through `setExport()` and the comment-aware write path instead.
- **`getKeys()` returns a list of names**, where jackiedo returns a map carrying each entry's line,
  export flag, value and comment.
- **`load($path, $restoreIfNotFound, $restorePath)` becomes `file($path)` or `on($env)`**, and
  restore-on-missing is not implemented.
- **`restore()` takes a backup name**, not an arbitrary path, and the name must be one the backup
  manager knows.

Two of jackiedo's defects are deliberately not reproduced: `getDotenvPackageVersion()` reads
`composer.lock` and indexes a filtered array, which fatals where no lock is committed — and this
family commits none — and its `setKeys()` carries a precedence bug that makes one ternary always
truthy.

## About these numbers

They are a reading taken on one day, not a standing state: four of these packages were committed to
in the fortnight before it. Re-derive before quoting. The checkouts are in `research/_src/` and are
gitignored on purpose — 26 foreign git histories do not belong in this repository's own.

---

[← Docs index](../README.md#documentation)
