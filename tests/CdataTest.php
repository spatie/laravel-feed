<?php

use Spatie\Feed\Helpers\Cdata;

it('keeps the text of a cdata section as given', function (string $text) {
    $document = new DOMDocument();

    expect($document->loadXML('<summary>'.Cdata::out($text).'</summary>'))->toBeTrue()
        ->and($document->documentElement->textContent)->toBe($text);
})->with([
    'plain text' => ['plain text'],
    'markup' => ['<p>Tom & "Jerry"</p>'],
    'a cdata end' => ['if (a[b[0]]> c)'],
    'two cdata ends' => [']]>]]>'],
    'tabs and newlines' => ["one\ttwo\nthree"],
    'unicode and xml control boundaries' => ["café 日本語 🎵\x20\x7F\u{0085}"],
]);

it('leaves out control characters that xml does not allow', function () {
    $document = new DOMDocument();
    $controls = implode('', array_map(chr(...), [...range(0, 8), 11, 12, ...range(14, 31)]));

    expect($document->loadXML('<summary>'.Cdata::out("café{$controls}]]>日本語 🎵").'</summary>'))->toBeTrue()
        ->and($document->documentElement->textContent)->toBe('café]]>日本語 🎵');
});

it('preserves carriage returns before xml line ending normalization', function () {
    expect(Cdata::out("one\rtwo\r\nthree"))->toContain("one\rtwo\r\nthree");
});
