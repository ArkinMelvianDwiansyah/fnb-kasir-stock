@props(['icon' => null, 'fallback' => \App\Support\CategoryIcon::DEFAULT_KEY])
@php
    $definition = \App\Support\CategoryIcon::get($icon, $fallback);
@endphp
<svg {{ $attributes->merge([
    'xmlns' => 'http://www.w3.org/2000/svg',
    'viewBox' => '0 0 24 24',
    'fill' => 'none',
    'stroke' => 'currentColor',
    'stroke-width' => '2',
    'stroke-linecap' => 'round',
    'stroke-linejoin' => 'round',
    'aria-hidden' => 'true',
]) }}>{!! $definition['svg'] !!}</svg>
