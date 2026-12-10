# Keep a comment on a key

An inline `# comment` beside a key survives a write. You do not have to do anything to keep it, and
there is no API to change it.

```php
use Simtabi\Laranail\EnvKit\Headless\Facades\EnvKit;

// .env holds:  APP_NAME=Acme # the public name
EnvKit::set('APP_NAME', 'Rebranded');
// .env holds:  APP_NAME=Rebranded # the public name
```

The comment is carried on the entry itself, so it also survives a rename and an export change, not
only a new value. What is **not** preserved is the original quoting: a changed value is re-encoded
from the formatter's own rules, so `"abc def"` rewritten to `xyz` comes back bare, and a value
holding a `#` is quoted so it cannot read back as a comment.

To add a standalone comment line of your own, use the document API's `withComment()`, which appends
a `# text` line rather than annotating a key.

See [Programmatic API](../tools/programmatic-api.md) for the document surface, and
[Architecture](../architecture.md) for what round-trips byte for byte.

---

[← Docs index](../../README.md#documentation)
