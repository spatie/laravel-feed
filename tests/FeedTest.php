<?php

use Illuminate\Http\Request;
use Spatie\Feed\Feed;

use function Spatie\Snapshots\assertMatchesSnapshot;

use Spatie\TestTime\TestTime;

beforeEach(function () {
    $this->feedNames = ['feed1', 'feed2', 'feed3', 'feed1.rss', 'feed1.json'];
});

test('all feeds are available on their registered routes', function () {
    collect($this->feedNames)->each(function (string $feedName) {
        $this->get("/feedBaseUrl/{$feedName}")->assertStatus(200);
    });
});

test('all feed items have expected data', function () {
    collect($this->feedNames)->each(function (string $feedName) {
        $generatedFeedContent = $this->get("/feedBaseUrl/{$feedName}")->getContent();

        expect($generatedFeedContent)->toBe(file_get_contents(
            __DIR__ . "/__snapshots__/FeedTest__all_feed_items_have_expected_data__s-{$feedName}.txt"
        ));
    });
});

it('escapes the image url in the atom feed', function () {
    config()->set('feed.feeds.feed1.image', 'https://cdn.example.com/logo.png?w=200&h=200');

    $feed = new DOMDocument();

    expect($feed->loadXML($this->get('/feedBaseUrl/feed1')->getContent()))->toBeTrue()
        ->and($feed->getElementsByTagName('logo')->item(0)->textContent)->toBe('https://cdn.example.com/logo.png?w=200&h=200');
});

it('renders xml feeds with control characters in cdata text', function (string $format, string $authorElement, string $summaryElement) {
    $text = "café\x00\x08\x0B\x0C\x0E\x1F]]>日本語 🎵\tend\r\n";
    $expected = "café]]>日本語 🎵\tend\n";
    $feed = new Feed($text, collect([
        [
            'id' => 1,
            'authorName' => $text,
            'title' => $text,
            'updated' => now(),
            'summary' => $text,
            'link' => '/song',
        ],
    ]), '/feed', "feed::{$format}", format: $format);

    $document = new DOMDocument();

    expect($document->loadXML($feed->toResponse(Request::capture())->content()))->toBeTrue();

    foreach ($document->getElementsByTagName('title') as $title) {
        expect($title->textContent)->toBe($expected);
    }

    $summaries = $document->getElementsByTagName($summaryElement);

    expect($document->getElementsByTagName($authorElement)->item(0)->textContent)->toBe($expected)
        ->and(trim($summaries->item($summaries->length - 1)->textContent))->toBe(trim($expected));
})->with([
    'atom' => ['atom', 'name', 'summary'],
    'rss' => ['rss', 'author', 'description'],
]);

it('can render all feed links via a view', function () {
    $feedLinksHtml = $this->get('/test-route')->getContent();

    assertMatchesSnapshot($feedLinksHtml);
});

it('can render all feed links via the blade component', function () {
    $feedLinksHtml = trim($this->get('/test-route-blade-component')->getContent());

    assertMatchesSnapshot($feedLinksHtml);
});

test('all feed items can have a custom view', function () {
    $response = $this->get('/feedBaseUrl/feed-with-custom-view');

    $response->assertStatus(200);

    $response->assertViewIs('feed::links');
});

it('can accept an array', function () {
    TestTime::freeze('Y-m-d H:i:s', '2020-01-01 00:00:00', 'Europe/Brussels');

    $feed = new Feed('title', collect([
        [
            'id' => 1,
            'authorName' => 'John',
            'authorEmail' => 'john@test.test',
            'title' => 'Song A',
            'updated' => now(),
            'summary' => 'summary A',
            'link' => 'link A',
        ],
        [
            'id' => 2,
            'authorName' => 'paul',
            'authorEmail' => 'paul@test.test',
            'title' => 'Song B',
            'updated' => now(),
            'summary' => 'summary B',
            'link' => 'link B',
        ],
    ]));

    $response = $feed->toResponse(Request::capture());

    assertMatchesSnapshot($response->content());
});

it('returns the correct content type', function () {
    $feeds = [
        'feed1' => 'application/xml',
        'feed1.rss' => 'application/xml',
        'feed1.json' => 'application/json',
    ];

    collect($feeds)->each(function (string $contentType, $feedName) {
        $response = $this->get("/feedBaseUrl/{$feedName}");

        $response->assertStatus(200);

        expect(
            (string)(str($response->headers->get('content-type'))->before(';'))
        )->toBe($contentType);
    });
});

it('preserves urls with query strings in decoded json feeds', function (string $query, string $mimeType) {
    config()->set('app.url', "https://example.com/?{$query}");

    $feed = new Feed('Songs', collect([
        [
            'id' => "https://example.com/id?{$query}",
            'authorName' => 'Freek',
            'title' => 'Song',
            'updated' => now(),
            'summary' => 'Summary',
            'link' => "https://example.com/song?{$query}",
            'image' => "https://example.com/cover.jpg?{$query}",
            'enclosure' => "https://example.com/song.mp3?{$query}",
            'enclosureLength' => 100,
            'enclosureType' => $mimeType,
        ],
    ]), "https://example.com/feed.json?{$query}", 'feed::json', 'Description', 'en-US', "/logo.png?{$query}", 'json');

    $json = json_decode($feed->toResponse(Request::capture())->content(), true, flags: JSON_THROW_ON_ERROR);

    expect($json['home_page_url'])->toBe("https://example.com/?{$query}")
        ->and($json['feed_url'])->toBe("https://example.com/feed.json?{$query}")
        ->and($json['icon'])->toBe("/logo.png?{$query}")
        ->and($json['items'][0]['id'])->toBe("https://example.com/id?{$query}")
        ->and($json['items'][0]['url'])->toBe("https://example.com/song?{$query}")
        ->and($json['items'][0]['image'])->toBe("https://example.com/cover.jpg?{$query}")
        ->and($json['items'][0]['attachments'][0]['url'])->toBe("https://example.com/song.mp3?{$query}")
        ->and($json['items'][0]['attachments'][0]['mime_type'])->toBe($mimeType);
})->with([
    'query parameters' => ['id=1&lang=en', 'audio/mpeg'],
    'json special characters and unicode' => ['name="été"&path=C:\\music&literal=&amp;', 'audio/mpeg; name="mix\\tape"'],
]);

it('preserves string values in decoded json feeds', function (string $value, array $categories) {
    $feed = new Feed($value, collect([
        [
            'id' => 1,
            'authorName' => $value,
            'title' => $value,
            'updated' => now(),
            'summary' => $value,
            'link' => '/song',
            'category' => $categories,
        ],
    ]), '/feed.json', 'feed::json', $value, $value, '', 'json');

    $json = json_decode($feed->toResponse(Request::capture())->content(), true, flags: JSON_THROW_ON_ERROR);

    expect($json['title'])->toBe($value)
        ->and($json['language'])->toBe($value)
        ->and($json['authors'])->toBe([['name' => $value]])
        ->and($json['items'][0]['authors'])->toBe([['name' => $value]])
        ->and($json['items'][0]['title'])->toBe($value)
        ->and($json['items'][0]['summary'])->toBe($value)
        ->and($json['items'][0]['content_html'])->toBe($value)
        ->and($json['items'][0]['tags'])->toBe(array_values($categories))
        ->and(array_key_exists('description', $json))->toBe(! empty($value));

    if (! empty($value)) {
        expect($json['description'])->toBe($value);
    }
})->with([
    'ordinary input' => ['A simple value', ['music', 'news']],
    'quotes and backslashes' => ['Tom\'s "best" C:\\notes & <news>', ['rock "n" roll', 'back\\slash']],
    'control characters' => ["Line\nbreak\tand\rcarriage return", ["line\nbreak", "tab\t"]],
    'unicode and keyed categories' => ['Beyoncé 日本語 🎵', [2 => 'café', 5 => '音楽']],
    'empty strings' => ['', ['']],
    'zero strings' => ['0', ['0']],
    'empty categories' => ['No tags', []],
]);

it('preserves optional fields in decoded json feeds', function (bool $includeOptionalFields) {
    $item = [
        'id' => 1,
        'authorName' => 'John',
        'title' => 'Song A',
        'updated' => now(),
        'summary' => 'Summary A',
        'link' => '/song',
    ];

    if ($includeOptionalFields) {
        $item += [
            'image' => '/song.jpg',
            'enclosure' => '/song.mp3',
            'enclosureType' => 'audio/mpeg',
            'enclosureLength' => 123,
        ];
    }

    $feed = new Feed(
        'Feed',
        collect([$item]),
        '/feed.json',
        'feed::json',
        $includeOptionalFields ? 'Description' : '',
        'en-US',
        $includeOptionalFields ? 'https://example.com/icon.jpg' : '',
        'json',
    );

    $json = json_decode($feed->toResponse(Request::capture())->content(), true, flags: JSON_THROW_ON_ERROR);

    expect(array_key_exists('description', $json))->toBe($includeOptionalFields)
        ->and(array_key_exists('icon', $json))->toBe($includeOptionalFields)
        ->and(array_key_exists('image', $json['items'][0]))->toBe($includeOptionalFields)
        ->and(array_key_exists('attachments', $json['items'][0]))->toBe($includeOptionalFields)
        ->and($json['items'][0]['tags'])->toBe([]);

    if ($includeOptionalFields) {
        expect($json['description'])->toBe('Description')
            ->and($json['icon'])->toBe('https://example.com/icon.jpg')
            ->and($json['items'][0]['image'])->toBe(url('/song.jpg'))
            ->and($json['items'][0]['attachments'])->toBe([
                ['url' => url('/song.mp3'), 'mime_type' => 'audio/mpeg', 'size_in_bytes' => 123],
            ]);
    }
})->with([true, false]);

it('renders an empty json feed', function () {
    $feed = new Feed('', collect(), '/feed.json', 'feed::json', format: 'json');

    $json = json_decode($feed->toResponse(Request::capture())->content(), true, flags: JSON_THROW_ON_ERROR);

    expect($json['title'])->toBe('')
        ->and($json['language'])->toBe('')
        ->and($json['authors'])->toBe([])
        ->and($json['items'])->toBe([])
        ->and($json)->not->toHaveKeys(['description', 'icon']);
});
