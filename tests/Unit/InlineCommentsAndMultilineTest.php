<?php

declare(strict_types=1);

use Simtabi\Laranail\EnvKit\Headless\Document\EnvDocument;

/**
 * Two losses that only showed on a WRITE, which is why nothing caught them: an untouched line
 * renders from its `$original` byte for byte, so a round-trip test passes while a rewritten line
 * silently loses its trailing `# note`, and a value quoted across physical lines was never read as
 * one value at all.
 */
it('keeps an inline comment when the value is rewritten', function (): void {
    $doc = EnvDocument::parse("APP_NAME=Acme # the public name\nAPP_ENV=local\n");

    expect($doc->get('APP_NAME'))->toBe('Acme')
        ->and($doc->withValue('APP_NAME', 'Rebranded')->render())
        ->toBe("APP_NAME=Rebranded # the public name\nAPP_ENV=local\n");
});

it('keeps an inline comment through a rename and an export change', function (): void {
    $doc = EnvDocument::parse("APP_NAME=Acme # keep me\n");

    expect($doc->renamed('APP_NAME', 'APP_TITLE')->render())->toBe("APP_TITLE=Acme # keep me\n")
        ->and($doc->withExport('APP_NAME', true)->render())->toBe("export APP_NAME=Acme # keep me\n");
});

it('keeps an inline comment on a quoted value, re-deriving the quoting', function (): void {
    $doc = EnvDocument::parse("TOKEN=\"abc def\" # rotated monthly\n");

    // A CHANGED value is re-encoded by the formatter's own rules, so the original quoting is not
    // preserved -- that is the package's documented minimal-diff behaviour and predates this
    // change. What the comment must not do is disappear, or move.
    expect($doc->get('TOKEN'))->toBe('abc def')
        ->and($doc->withValue('TOKEN', 'xyz')->render())->toBe("TOKEN=xyz # rotated monthly\n")
        ->and($doc->withValue('TOKEN', 'a b')->render())->toBe("TOKEN=\"a b\" # rotated monthly\n");
});

it('invents no comment where a hash is part of the value', function (): void {
    // No whitespace before the `#`, so it is not a comment -- the rule the decoder always had.
    $doc = EnvDocument::parse("A=a#nospace\nB=\"p@ss word#1\"\n");

    // The encoder quotes any value holding a `#`, which is what stops a written value from
    // being read back as a comment -- so writing one is quoted even though reading it was not.
    expect($doc->get('A'))->toBe('a#nospace')
        ->and($doc->get('B'))->toBe('p@ss word#1')
        ->and($doc->withValue('A', 'a#still')->render())->toContain("A=\"a#still\"\n");
});

it('quotes a written value that would otherwise read back as a comment', function (): void {
    // The hazard the comment support must not open: a value containing ` # ` written bare would
    // come back as a shorter value plus a comment.
    $doc = EnvDocument::parse("A=1\n")->withValue('A', 'keep # this');

    expect(EnvDocument::parse($doc->render())->get('A'))->toBe('keep # this');
});

it('reads a value quoted across several physical lines as one value', function (): void {
    $raw = "KEY=\"line-one\nline-two\nline-three\"\nAFTER=1\n";
    $doc = EnvDocument::parse($raw);

    expect($doc->get('KEY'))->toBe("line-one\nline-two\nline-three")
        ->and($doc->get('AFTER'))->toBe('1')
        ->and($doc->keys())->toBe(['KEY', 'AFTER'])
        ->and($doc->render())->toBe($raw);
});

it('reads a single-quoted multiline value, and takes no escapes in it', function (): void {
    $raw = "KEY='one\ntwo'\n";

    expect(EnvDocument::parse($raw)->get('KEY'))->toBe("one\ntwo")
        ->and(EnvDocument::parse($raw)->render())->toBe($raw);
});

it('treats a hash line inside a multiline value as part of the value', function (): void {
    $raw = "K=\"a\n# not a comment\nb\"\n";
    $doc = EnvDocument::parse($raw);

    expect($doc->get('K'))->toBe("a\n# not a comment\nb")
        ->and($doc->render())->toBe($raw);
});

it('leaves an unclosed quote alone instead of swallowing the rest of the file', function (): void {
    // A stray quote must not consume every following line: the keys after it stay readable, and
    // the doctor is what reports the malformed line.
    $raw = "BROKEN=\"never closed\nGOOD=yes\n";
    $doc = EnvDocument::parse($raw);

    expect($doc->get('GOOD'))->toBe('yes')
        ->and($doc->render())->toBe($raw);
});
