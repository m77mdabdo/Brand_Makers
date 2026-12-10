@props(['data'])

{{--
    Structured data for search engines (schema.org, JSON-LD).

    JSON_HEX_TAG turns every < and > into < / >, so no value —
    an article title, an FAQ answer an admin typed — can close the script
    element early and inject markup. The key is spelled '@'.'context'
    because Blade would compile a literal @context as its own directive. The block is data, not code: the
    browser never executes it, so the CSP has nothing to allow.
--}}
<script type="application/ld+json">{!! json_encode(
    array_filter([('@'.'context') => 'https://schema.org'] + $data, fn ($value) => $value !== null && $value !== '' && $value !== []),
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP
) !!}</script>
