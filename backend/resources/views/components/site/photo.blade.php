{{-- Photo du site : WebP en deux tailles + JPEG de secours, dimensions fixées (pas de saut de mise en page). --}}
@props(['name', 'alt' => '', 'sizes' => '100vw', 'eager' => false, 'parallax' => true, 'fill' => false])
@php
    $set = [
        'etudiants' => [[640, 1280], 4 / 3],
        'conseil' => [[640, 1280], 4 / 3],
        'sourire' => [[640, 1280], 4 / 3],
        'candidate' => [[480, 960], 4 / 5],
        'ensemble' => [[480, 960], 4 / 5],
    ][$name];
    [[$small, $large], $ratio] = $set;
    $base = '/images/site/'.$name;
@endphp
<picture class="{{ $fill ? 'absolute inset-0' : 'block h-full w-full' }} overflow-hidden" @if ($parallax) data-parallax @endif>
    <source type="image/webp" srcset="{{ $base }}-{{ $small }}.webp {{ $small }}w, {{ $base }}-{{ $large }}.webp {{ $large }}w" sizes="{{ $sizes }}">
    <img src="{{ $base }}-{{ $small }}.jpg" alt="{{ $alt }}" width="{{ $small }}" height="{{ (int) round($small / $ratio) }}"
         @if ($eager) fetchpriority="high" @else loading="lazy" @endif decoding="async"
         {{ $attributes->merge(['class' => 'photo h-full w-full object-cover']) }}>
</picture>
