{
    "version": "https://jsonfeed.org/version/1.1",
    "title": {!! json_encode($meta['title']) !!},
@if(!empty($meta['description']))
    "description": {!! json_encode($meta['description']) !!},
@endif
    "home_page_url": {!! json_encode(config('app.url'), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!},
    "feed_url": {!! json_encode(url($meta['link']), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!},
    "language": {!! json_encode($meta['language']) !!},
@if(!empty($meta['image']))
    "icon": {!! json_encode($meta['image'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!},
@endif
    "authors": [@foreach($items->unique('authorName') as $item){
            "name": {!! json_encode($item->authorName) !!}
        }@if(! $loop->last),@endif
@endforeach

    ],
    "items": [@foreach($items as $item){
            "id": {!! json_encode(url($item->id), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!},
            "title": {!! json_encode($item->title) !!},
            "url": {!! json_encode(url($item->link), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!},
            "content_html": {!! json_encode($item->summary) !!},
            "summary": {!! json_encode($item->summary) !!},
            "date_published": "{{ $item->timestamp() }}",
            "date_modified": "{{ $item->timestamp() }}",
            "authors": [{ "name": {!! json_encode($item->authorName) !!} }],
@if($item->__isset('image'))
            "image": {!! json_encode(url($item->image), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!},
@endif
@if($item->__isset('enclosure'))
            "attachments": [
                {
                    "url": {!! json_encode(url($item->enclosure), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!},
                    "mime_type": {!! json_encode($item->enclosureType, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!},
                    "size_in_bytes": {{ $item->enclosureLength }}
                }
            ],
@endif
            "tags": [ {!! implode(',', array_map(fn($c) => json_encode($c), $item->category)) !!} ]
        }@if(! $loop->last),
@endif
        @endforeach

    ]
}
