# Store a multiline value

A quoted value spanning several physical lines — a JSON blob, a PEM-encoded key, a banner — is read
as one value.

```dotenv
FEATURE_MATRIX="{
  \"beta\": true,
  \"regions\": [\"eu\", \"us\"]
}"
AFTER=1
```

```php
EnvKit::get('FEATURE_MATRIX');  // the whole blob, newlines intact
EnvKit::get('AFTER');           // "1" -- the keys after it are unaffected
```

A PEM-encoded key behaves the same way, and is the usual reason to want this. Keep the real one out
of your repository and out of documentation: secret scanning cannot tell an example key from a live
one, so a sample block in a committed file becomes an incident someone has to close by hand.

Three behaviours are worth knowing before you rely on this:

- A `#` line **inside** a quoted value is part of the value, not a comment.
- An opening quote that never closes is left exactly as it was, so a stray quote cannot swallow the
  rest of the file; `laranail::env-kit.doctor` reports the malformed line.
- Writing a new multiline value re-encodes it as a single escaped line. The value is preserved; the
  bytes are not.

Single quotes work too, and take no escape sequences.

See [Programmatic API](../tools/programmatic-api.md) and [Doctor](../tools/doctor.md).

---

[← Docs index](../../README.md#documentation)
