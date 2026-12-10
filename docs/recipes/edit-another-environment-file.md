# Edit another environment file

Target one file for a single call, or move the default for the whole application.

```php
use Simtabi\Laranail\EnvKit\Headless\Facades\EnvKit;

EnvKit::file(base_path('.env.staging'))->set('APP_ENV', 'staging');
EnvKit::on('testing')->get('DB_DATABASE');   // .env.testing, beside the base file
```

`file()` takes a path; `on()` takes an environment name and resolves `.env.<name>` next to the base
file. Both return a handle, so the protections travel with it: the same protected keys, the same
backup, the same production guard.

To move the default for every call, set `ENV_KIT_PATH`, or publish the config and change `path`.

```bash
php artisan laranail::env-kit.get APP_ENV --file=.env.staging
```

See [Configuration](../configuration.md) and [CLI](../tools/cli.md).

---

[← Docs index](../../README.md#documentation)
