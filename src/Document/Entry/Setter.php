<?php

declare(strict_types=1);

namespace Simtabi\Laranail\EnvKit\Headless\Document\Entry;

use Simtabi\Laranail\EnvKit\Headless\Support\ValueFormatter;

/**
 * A `KEY=value` assignment. `$value` is the LOGICAL value (unquoted/unescaped —
 * what `get()` returns); the raw representation is produced by {@see ValueFormatter}.
 *
 * `$comment` is the line's own trailing `# …`, without the `#`, and null when it has none. It is
 * carried so that writing a value does not delete the note beside it: an unchanged line renders
 * from `$original` byte for byte, but a changed one re-encodes, and before this was modelled the
 * comment was simply dropped.
 */
final class Setter extends AbstractEntry
{
    public function __construct(
        public readonly string $key,
        public readonly string $value,
        public readonly bool $export = false,
        public readonly bool $alwaysQuote = false,
        ?string $original = null,
        public readonly ?string $comment = null,
    ) {
        parent::__construct($original);
    }

    public function render(): string
    {
        // Unchanged → byte-fidelity; changed/new → re-encode per §3B (minimal-diff).
        if ($this->original !== null) {
            return $this->original;
        }

        $prefix = $this->export ? 'export ' : '';
        $suffix = $this->comment === null ? '' : ' # ' . $this->comment;

        return $prefix . $this->key . '=' . ValueFormatter::encode($this->value, $this->alwaysQuote) . $suffix;
    }

    /** A new, dirty Setter for the same key with a different value, keeping its comment. */
    public function withValue(string $value): self
    {
        return new self($this->key, $value, $this->export, $this->alwaysQuote, comment: $this->comment);
    }
}
