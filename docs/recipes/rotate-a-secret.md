# Rotate a secret

Rotation is an ordinary write, so the backup and the audit entry come for free. What you add is a
way of entering the value that does not put it in your shell history, and a check afterwards.

## Do not pass the value on the command line

```bash
php artisan laranail::env-kit.set MAIL_PASSWORD 'the-new-value'   # lands in shell history
```

It works, and the value is then in `~/.zsh_history`. Two better routes:

```bash
php artisan laranail::env-kit.edit        # the interactive editor, value typed into a field
```

```php
EnvKit::set('MAIL_PASSWORD', $valueFromYourSecretStore);
```

> **Omitting the value does not prompt you for it.** `laranail::env-kit.set MAIL_PASSWORD` writes an
> **empty string** — the argument is optional and defaults to `''`. There is no interactive fallback
> on this command, so a half-remembered habit from another tool blanks the key instead of asking.

## Before and after

```bash
php artisan laranail::env-kit.backup      # a copy now, beyond the automatic one
php artisan laranail::env-kit.doctor      # re-parse, permissions, schema
```

The command takes a plain timestamped backup; a *named* one is API-only, through
`EnvKit::backup('before-smtp-rotation')`.

Two defaults apply whether you want them or not. `DB_PASSWORD` is in `protected_keys`, so EnvKit
refuses to write it at all until you take it out of that list on purpose. And every key matching
`*_PASSWORD`, `*_SECRET` or `*_TOKEN` is masked in listings and in the audit log, so rotating one
does not print it.

## If the new value is wrong

```bash
php artisan laranail::env-kit.backups
php artisan laranail::env-kit.restore           # the latest, or name one
```

`restore` deliberately skips key validation and the protected-key guard, so a tampered backup can
reintroduce a protected key — treat the backup directory as being as sensitive as `.env` itself.

See [Audit events](../tools/audit-events.md), [Encryption](../tools/encryption.md),
[TUI](../tools/tui.md) and [Configuration](../configuration.md).

---

[← Docs index](../../README.md#documentation)
