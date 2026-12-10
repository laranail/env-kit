<?php

declare(strict_types=1);

namespace Simtabi\Laranail\EnvKit\Headless\Document;

use Simtabi\Laranail\EnvKit\Headless\Document\Entry\Setter;
use Simtabi\Laranail\EnvKit\Headless\Document\Entry\Comment;
use Simtabi\Laranail\EnvKit\Headless\Support\ValueFormatter;
use Simtabi\Laranail\EnvKit\Headless\Contracts\EntryInterface;
use Simtabi\Laranail\EnvKit\Headless\Document\Entry\EmptyLine;

/**
 * Parses raw .env text into an immutable {@see EnvDocument}, capturing the
 * document's line-ending, BOM and trailing-newline so the writer can reproduce
 * the file faithfully. Keys may contain digits after the first char (unlike
 * some sources that reject e.g. `S3_BUCKET`).
 */
final class EnvParser
{
    private const BOM = "\xEF\xBB\xBF";

    private const SETTER = '/^(\s*)(export\s+)?([A-Za-z_][A-Za-z0-9_]*)\s*=(.*)$/s';

    public function parse(string $raw): EnvDocument
    {
        $hasBom = str_starts_with($raw, self::BOM);
        if ($hasBom) {
            $raw = substr($raw, strlen(self::BOM));
        }

        $crlf = substr_count($raw, "\r\n");
        $lf = substr_count($raw, "\n") - $crlf;
        $eol = $crlf > $lf ? "\r\n" : "\n";

        $trailingNewline = $raw !== '' && (str_ends_with($raw, "\n") || str_ends_with($raw, "\r"));

        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [''];
        if ($trailingNewline && end($lines) === '') {
            array_pop($lines);
        }

        $entries = array_map($this->parseLine(...), $this->joinMultiline($lines, $eol));

        return new EnvDocument($entries, $eol, $hasBom, $trailingNewline);
    }

    /** Whether $text holds an unescaped $quote at or after $from. */
    private static function closes(string $text, string $quote, int $from): bool
    {
        $length = strlen($text);

        for ($i = $from; $i < $length; $i++) {
            // Only a double-quoted value takes backslash escapes.
            if ($quote === '"' && $text[$i] === '\\') {
                $i++;

                continue;
            }

            if ($text[$i] === $quote) {
                return true;
            }
        }

        return false;
    }

    /**
     * Join the physical lines of a value quoted across several of them, so the parser sees one
     * logical assignment -- a PEM key or a JSON blob, which `.env` writers do produce.
     *
     * A `#` line inside such a value is part of the value and not a comment, which is why this
     * runs before {@see parseLine()} rather than inside it. An opening quote that never closes is
     * left alone: the lines stay as they were, and the doctor reports the malformed one, so a
     * stray quote cannot swallow the rest of the file.
     *
     * @param list<string> $lines
     *
     * @return list<string>
     */
    private function joinMultiline(array $lines, string $eol): array
    {
        $joined = [];
        $count = count($lines);

        for ($i = 0; $i < $count; $i++) {
            $line = $lines[$i];

            if (preg_match(self::SETTER, $line, $matches) !== 1) {
                $joined[] = $line;

                continue;
            }

            $raw = ltrim($matches[4]);
            $quote = $raw === '' ? '' : $raw[0];

            // Only an opening quote with no closing quote after it can continue onto the next line.
            if (($quote !== '"' && $quote !== "'") || self::closes($raw, $quote, 1)) {
                $joined[] = $line;

                continue;
            }

            $buffer = $line;
            $closed = false;

            for ($next = $i + 1; $next < $count; $next++) {
                $buffer .= $eol . $lines[$next];

                if (self::closes($lines[$next], $quote, 0)) {
                    $i = $next;
                    $closed = true;

                    break;
                }
            }

            $joined[] = $closed ? $buffer : $line;
        }

        return $joined;
    }

    private function parseLine(string $line): EntryInterface
    {
        if (trim($line) === '') {
            return new EmptyLine($line);
        }

        $trimmed = ltrim($line);
        if (str_starts_with($trimmed, '#')) {
            return new Comment(ltrim(substr($trimmed, 1)), $line);
        }

        if (preg_match(self::SETTER, $line, $m) === 1) {
            [$value, $comment] = ValueFormatter::split($m[4]);

            return new Setter(
                key: $m[3],
                value: $value,
                export: $m[2] !== '',
                original: $line,
                comment: $comment,
            );
        }

        // Malformed/unknown line: preserve verbatim (lossless); doctor flags it.
        return new Comment($trimmed, $line);
    }
}
