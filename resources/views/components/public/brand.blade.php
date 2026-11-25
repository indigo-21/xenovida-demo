@props(['link' => true])

{{-- Brand mark: first word of the app name plain, the rest in the accent colour. --}}
@php
    $parts = preg_split('/\s+/', trim(config('app.name')), 2);
    $tag = $link ? 'a' : 'span';
    $attrs = $link ? ['class' => 'brand', 'href' => route('home')] : ['class' => 'brand'];
@endphp
<{{ $tag }} {{ $attributes->merge($attrs) }}>{{ $parts[0] }}@if (! empty($parts[1]))<span>{{ $parts[1] }}</span>@endif</{{ $tag }}>
