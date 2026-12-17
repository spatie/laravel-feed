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
]);

it('leaves out control characters that xml does not allow', function () {
    $document = new DOMDocument();

    expect($document->loadXML('<summary>'.Cdata::out("Line one\x0BLine two\x1F").'</summary>'))->toBeTrue()
        ->and($document->documentElement->textContent)->toBe('Line oneLine two');
});
