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
]);
