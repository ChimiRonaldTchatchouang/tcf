{{--
  Bloc coloré de la charte : fond doux au repos, fond plein au survol (le texte passe en on-deep).
  Les enfants héritent de la couleur du texte : ne pas leur mettre text-ink ni text-ink-muted (lisibilité au survol).
  Classes écrites en entier pour que Tailwind les trouve.
--}}
@props(['tone' => 'accent', 'as' => 'div', 'hover' => true])
@php
    $tones = [
        'accent' => ['bg-accent-soft', 'hover:bg-accent-deep focus-within:bg-accent-deep'],
        'sun' => ['bg-sun-soft', 'hover:bg-sun-deep focus-within:bg-sun-deep'],
        'co' => ['bg-skill-co-soft', 'hover:bg-skill-co-deep focus-within:bg-skill-co-deep'],
        'ce' => ['bg-skill-ce-soft', 'hover:bg-skill-ce-deep focus-within:bg-skill-ce-deep'],
        'ee' => ['bg-skill-ee-soft', 'hover:bg-skill-ee-deep focus-within:bg-skill-ee-deep'],
        'eo' => ['bg-skill-eo-soft', 'hover:bg-skill-eo-deep focus-within:bg-skill-eo-deep'],
    ];
    [$soft, $deep] = $tones[$tone];
    $class = 'group/tone rounded-lg text-ink transition-colors duration-[200ms] '.$soft.($hover ? ' '.$deep.' hover:text-on-deep focus-within:text-on-deep' : '');
@endphp
<{{ $as }} {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</{{ $as }}>
