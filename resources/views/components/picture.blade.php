@props([
    // Key in public/images/manifest.json, e.g. "services/llc-formation".
    'key' => null,
    // A path on the public disk that an admin uploaded. Wins over the key.
    'upload' => null,
    'alt' => '',
    // How wide the image is drawn at each breakpoint, so the browser can
    // pick the right file from srcset before layout. Defaults to "full
    // width up to the content column".
    'sizes' => '(min-width: 1280px) 1200px, 100vw',
    // true only for an image visible without scrolling (it is the LCP
    // element there); everything else loads lazily.
    'eager' => false,
])

@php
    $shipped = $key ? App\Support\ShippedImages::get($key) : null;
@endphp

@if ($upload)
    <img
        src="{{ Storage::url($upload) }}"
        alt="{{ $alt }}"
        loading="{{ $eager ? 'eager' : 'lazy' }}"
        decoding="async"
        {{ $attributes }}
    >
@elseif ($shipped)
    <img
        src="{{ $shipped['src'] }}"
        srcset="{{ $shipped['srcset'] }}"
        sizes="{{ $sizes }}"
        width="{{ $shipped['width'] }}"
        height="{{ $shipped['height'] }}"
        alt="{{ $alt }}"
        loading="{{ $eager ? 'eager' : 'lazy' }}"
        @if ($eager) fetchpriority="high" @endif
        decoding="async"
        {{ $attributes }}
    >
@endif
