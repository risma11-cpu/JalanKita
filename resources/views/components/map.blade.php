@props(['markers'])
<div {{ $attributes->class(['isolate w-full overflow-hidden rounded-lg bg-soft']) }}
     data-map-markers="{{ json_encode($markers) }}"
     data-lat="{{ config('jalankita.map.lat') }}"
     data-lng="{{ config('jalankita.map.lng') }}"
     data-zoom="{{ config('jalankita.map.zoom') }}"></div>