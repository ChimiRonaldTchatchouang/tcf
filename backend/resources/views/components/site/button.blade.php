@props(['href' => null, 'variant' => 'primary', 'icon' => null, 'type' => 'button'])
@php
$base = 'inline-flex w-full items-center justify-center gap-2 rounded-sm px-6 text-headline transition-opacity duration-[120ms] active:opacity-70 sm:w-auto';
$variants = [
    // Une seule action principale (accent) par écran : la même partout sur une page.
    'primary' => 'min-h-13 bg-accent text-on-accent hover:opacity-90',
    'secondary' => 'min-h-12 bg-surface text-ink hover:bg-line',
    'on-surface' => 'min-h-12 bg-bg text-ink hover:bg-line',
    'ghost' => 'min-h-12 bg-transparent text-accent hover:bg-accent-soft',
];
$class = $base.' '.$variants[$variant];
@endphp
@if ($href)
<a href="{{ $href }}" {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}@if ($icon)<x-icon :name="$icon" :size="20" />@endif</a>
@else
<button type="{{ $type }}" {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}@if ($icon)<x-icon :name="$icon" :size="20" />@endif</button>
@endif
