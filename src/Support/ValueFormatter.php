<?php

declare(strict_types=1);

namespace Simtabi\Laranail\EnvKit\Headless\Support;

/**
 * Encodes/decodes the value side of a `KEY=value` line per the §3B spec, so our
 * output round-trips through vlucas/phpdotenv. Stateless and deterministic.
 */
final class ValueFormatter
{
    /** Escape sequences inside a double-quoted value (encode direction). */
    private const ENCODE_MAP = [
        '\\' => '\\\\',
        '"'  => '\\"',
        '$'  => '\\$',
        "\n" => '\\n',
        "\r" => '\\r',
        "\t" => '\\t',
    ];

    /** Inverse of ENCODE_MAP (decode direction). */
    private const DECODE_MAP = [
        '\\\\' => '\\',
        '\\"'  => '"',
        '\\$'  => '$',
        '\\n'  => "\n",
        '\\r'  => "\r",
        '\\t'  => "\t",
        '\\f'  => "\f",
        '\\v'  => "\v",
    ];

    /**
     * Does this value require double-quoting on write?
     *
     * Quote when it contains whitespace, a `#` (would start an inline comment),
     * quotes/backtick, `$` (interpolation), a backslash, or has leading/trailing
     * whitespace. A bare `=` does NOT need quoting — dotenv splits a line on the
     * FIRST `=` only, so `URL=https://h/db?a=1` is unambiguous unquoted.
     */
    public static function needsQuoting(string $value): bool
    {
        if ($value === '') {
            return false;
        }

        if ($value !== trim($value)) {
            return true;
        }

        return (bool) preg_match('/[\s#"\'`$\\\\]/', $value);
    }

    /** Encode a logical value into the raw RHS of a `KEY=` line. */
    public static function encode(string $value, bool $alwaysQuote = false): string
    {
        if ($value === '') {
            return '';
        }

        if (! $alwaysQuote && ! self::needsQuoting($value)) {
            return $value;
        }

        return '"' . strtr($value, self::ENCODE_MAP) . '"';
    }

    /** Decode the raw RHS of a `KEY=` line back into a logical value. */
    public static function decode(string $raw): string
    {
        return self::split($raw)[0];
    }

    /**
     * Split the raw RHS of a `KEY=` line into its logical value and its inline comment.
     *
     * The value is decoded exactly as {@see decode()} has always decoded it -- including the
     * closing quote being the LAST one on the line, so a `#` comment containing a quote still
     * confuses it, as it always did. What is new is that the comment is RETURNED instead of
     * discarded, so writing the value can put it back.
     *
     * @return array{string, ?string} the value, and the comment without its `#` (null: none)
     */
    public static function split(string $raw): array
    {
        $raw = ltrim($raw);

        if ($raw === '') {
            return ['', null];
        }

        $quote = $raw[0];

        if (($quote === '"' || $quote === "'") && ($end = strrpos($raw, $quote)) > 0) {
            $inner = substr($raw, 1, $end - 1);

            return [
                $quote === '"' ? strtr($inner, self::DECODE_MAP) : $inner,
                self::commentIn(substr($raw, $end + 1)),
            ];
        }

        // Unquoted: an inline ` # comment` ends the value; trailing space is trimmed.
        if (preg_match('/^(.*?)\s+#(.*)$/s', $raw, $matches) === 1) {
            return [rtrim($matches[1]), ltrim($matches[2])];
        }

        return [rtrim($raw), null];
    }

    /** The comment in the text after a quoted value, or null when there is none. */
    private static function commentIn(string $after): ?string
    {
        $after = ltrim($after);

        return str_starts_with($after, '#') ? ltrim(substr($after, 1)) : null;
    }
}
