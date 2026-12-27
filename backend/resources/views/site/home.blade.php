@extends('site.layout', ['page' => 'home'])
@php
    use App\Http\Controllers\SiteController;
    use App\Support\Contact;
    // Classes écrites en entier pour que Tailwind les trouve.
    $dot = ['co' => 'bg-skill-co', 'ce' => 'bg-skill-ce', 'ee' => 'bg-skill-ee', 'eo' => 'bg-skill-eo'];
    $text = ['co' => 'text-skill-co', 'ce' => 'text-skill-ce', 'ee' => 'text-skill-ee', 'eo' => 'text-skill-eo'];
    $skillIcon = ['co' => 'headphones', 'ce' => 'book-open', 'ee' => 'pen-line', 'eo' => 'mic'];
@endphp

@section('content')
{{-- Accroche : texte à gauche, photo à droite avec deux puces flottantes (jamais de score sur une photo) --}}
<section class="mx-auto w-full max-w-admin px-5 pt-6 pb-12 md:px-8 lg:pt-10 lg:pb-16">
    <div class="grid items-stretch gap-4 lg:grid-cols-2">
        <div class="flex flex-col justify-center gap-6 rounded-lg bg-surface p-6 md:p-10">
            <p class="inline-flex w-fit items-center gap-2 rounded-full bg-bg px-4 py-2 text-callout text-ink">
                <x-icon name="target" :size="20" class="text-accent" />{{ __('site.home.eyebrow') }}
            </p>
            <h1 class="text-display text-ink">
                {{ __('site.home.title_1') }}
                <span class="relative whitespace-nowrap text-accent">{{ __('site.home.title_highlight') }}<span class="absolute inset-x-0 -bottom-1 h-1.5 rounded-full bg-sun" aria-hidden="true"></span></span>
                {{ __('site.home.title_2') }}
            </h1>
            <p class="max-w-content text-body text-ink-muted">{{ __('site.home.lead') }}</p>
            <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                <x-site.button href="/app/objectif" icon="arrow-right" class="sm:whitespace-nowrap">{{ __('site.cta.start') }}</x-site.button>
                <x-site.button href="/app/compte?mode=login" variant="on-surface" class="sm:whitespace-nowrap">{{ __('site.cta.login') }}</x-site.button>
            </div>
            <ul class="flex flex-col gap-2 text-callout text-ink-muted sm:flex-row sm:flex-wrap sm:gap-x-6">
                @foreach (__('site.home.trust') as $line)
                <li class="flex items-center gap-2"><x-icon name="circle-check" :size="20" class="text-success" />{{ $line }}</li>
                @endforeach
            </ul>
        </div>

        <figure class="relative min-h-80 overflow-hidden rounded-lg bg-surface lg:min-h-0">
            <x-site.photo name="etudiants" :alt="__('site.home.photo_hero')" sizes="(min-width: 1024px) 560px, 100vw" eager fill />
            <ul class="absolute inset-x-4 bottom-4 flex flex-col items-start gap-2 sm:inset-x-auto sm:left-4">
                <li class="flex items-center gap-2 rounded-full bg-bg px-4 py-2 text-callout text-ink shadow-float">
                    <span class="flex size-8 items-center justify-center rounded-full bg-accent-soft text-accent"><x-icon name="clipboard-check" :size="20" /></span>{{ __('site.home.chips.exams') }}
                </li>
                <li class="flex items-center gap-2 rounded-full bg-bg px-4 py-2 text-callout text-ink shadow-float">
                    <span class="flex size-8 items-center justify-center rounded-full bg-success-soft text-success"><x-icon name="wifi-off" :size="20" /></span>{{ __('site.home.chips.offline') }}
                </li>
            </ul>
        </figure>
    </div>
</section>

{{-- Trust Learning en chiffres : cartes pleines à gros chiffres (chiffres réels du produit, jamais d'avis ni de score sur une photo) --}}
<section class="mx-auto w-full max-w-admin px-5 pb-14 md:px-8" aria-label="{{ __('site.home.stats.label') }}">
    <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-12">
        <figure class="relative min-h-72 overflow-hidden rounded-lg bg-surface md:row-span-2 lg:col-span-5">
            <x-site.photo name="sourire" :alt="__('site.home.stats.photo')" sizes="(min-width: 1024px) 520px, (min-width: 768px) 50vw, 100vw" fill />
        </figure>
        @foreach ([['exams', '#offre', 'bg-accent-deep text-on-deep hover:bg-ink hover:text-bg', 'lg:col-span-7'], ['audios', route('site.tips').'#comprehension', 'bg-skill-eo-soft text-ink hover:bg-skill-eo-deep hover:text-on-deep', 'lg:col-span-4'], ['free', '/app/objectif', 'bg-sun-soft text-ink hover:bg-sun-deep hover:text-on-deep', 'lg:col-span-3']] as [$key, $href, $colors, $span])
        <a href="{{ $href }}" class="group/stat relative flex min-h-44 flex-col justify-end gap-2 rounded-lg p-6 transition-colors duration-[200ms] {{ $colors }} {{ $span }}">
            <span class="absolute top-5 right-5 flex size-12 items-center justify-center rounded-full border-2 border-current transition-transform duration-[200ms] group-hover/stat:-rotate-45" aria-hidden="true"><x-icon name="arrow-right" :size="20" /></span>
            <span class="text-display tabular">{{ __('site.home.stats.'.$key.'.value') }}</span>
            <span class="max-w-xs text-headline">{{ __('site.home.stats.'.$key.'.text') }}</span>
        </a>
        @endforeach
    </div>
</section>

{{-- Les 4 épreuves --}}
<section class="mx-auto flex w-full max-w-admin flex-col gap-8 px-5 pb-14 md:px-8" aria-labelledby="skills-title">
    <div class="flex max-w-content flex-col gap-2">
        <h2 id="skills-title" class="text-title-1 text-ink">{{ __('site.home.skills_title') }}</h2>
        <p class="text-body text-ink-muted">{{ __('site.home.skills_lead') }}</p>
    </div>
    <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach (__('site.home.skills') as $skill => $s)
        <x-site.tone as="li" :tone="$skill" class="flex flex-col gap-3 p-5">
            <span class="flex size-12 items-center justify-center rounded-full bg-bg {{ $text[$skill] }}"><x-icon :name="$skillIcon[$skill]" /></span>
            <div class="flex flex-col gap-1">
                <p class="text-caption">{{ strtoupper($skill) }}</p>
                <h3 class="text-headline">{{ $s['name'] }}</h3>
            </div>
            <p class="text-callout">{{ $s['text'] }}</p>
            <p class="mt-auto flex items-center gap-2 text-caption tabular"><x-icon name="timer" :size="20" />{{ $s['meta'] }}</p>
        </x-site.tone>
        @endforeach
    </ul>
</section>

{{-- Ce qui fait la différence : bloc sombre, photo au centre --}}
<section class="mx-auto w-full max-w-admin px-5 md:px-8" aria-labelledby="features-title">
    <div class="flex flex-col gap-8 rounded-lg bg-ink p-6 text-bg md:p-10">
        <div class="mx-auto flex max-w-content flex-col gap-2 text-center">
            <h2 id="features-title" class="text-title-1">{{ __('site.home.features_title') }}</h2>
            <p class="text-body text-line">{{ __('site.home.features_lead') }}</p>
        </div>
        @php $features = __('site.home.features'); @endphp
        <div class="grid items-center gap-6 lg:grid-cols-3">
            <figure class="mx-auto aspect-4/5 w-full max-w-xs overflow-hidden rounded-lg lg:order-2 lg:max-w-none">
                <x-site.photo name="candidate" :alt="__('site.home.photo_features')" sizes="(min-width: 1024px) 340px, 320px" />
            </figure>
            @foreach ([array_slice($features, 0, 2), array_values(array_slice($features, 2))] as $col => $group)
            <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-1 {{ $col === 0 ? 'lg:order-1' : 'lg:order-3' }}">
                @foreach ($group as $i => $f)
                <x-site.tone as="li" :tone="['accent', 'sun', 'eo', 'co'][$col * 2 + $i]" class="flex flex-col gap-3 p-5">
                    <span class="flex size-12 items-center justify-center rounded-full bg-bg text-ink"><x-icon :name="$f['icon']" /></span>
                    <h3 class="text-headline">{{ $f['title'] }}</h3>
                    <p class="text-callout">{{ $f['text'] }}</p>
                </x-site.tone>
                @endforeach
            </ul>
            @endforeach
        </div>
    </div>
</section>

{{-- Comment ça marche : photo d'accompagnement + 3 étapes --}}
<section class="mx-auto grid w-full max-w-admin items-center gap-8 px-5 py-14 md:px-8 lg:grid-cols-2 lg:gap-12" aria-labelledby="steps-title">
    <figure class="aspect-4/3 overflow-hidden rounded-lg bg-surface">
        <x-site.photo name="conseil" :alt="__('site.home.photo_steps')" sizes="(min-width: 1024px) 560px, 100vw" />
    </figure>
    <div class="flex flex-col gap-6">
        <h2 id="steps-title" class="text-title-1 text-ink">{{ __('site.home.steps_title') }}</h2>
        <ol class="flex flex-col gap-3">
            @foreach (__('site.home.steps') as $i => $step)
            <x-site.tone as="li" :tone="['accent', 'sun', 'eo'][$i]" class="flex gap-4 p-5">
                <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-bg text-title-2 text-ink tabular" aria-hidden="true">{{ $i + 1 }}</span>
                <div class="flex flex-col gap-1">
                    <h3 class="text-headline">{{ $step['title'] }}</h3>
                    <p class="text-callout">{{ $step['text'] }}</p>
                </div>
            </x-site.tone>
            @endforeach
        </ol>
    </div>
</section>

{{-- Vrais résultats, anonymisés --}}
<section class="bg-surface py-14" aria-labelledby="results-title">
    <div class="mx-auto flex w-full max-w-admin flex-col gap-8 px-5 md:px-8">
        <div class="flex max-w-content flex-col gap-2">
            <h2 id="results-title" class="text-title-1 text-ink">{{ __('site.home.results_title') }}</h2>
            <p class="text-body text-ink-muted">{{ __('site.home.results_lead') }}</p>
        </div>
        <ul class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($results as $r)
            <li class="flex flex-col gap-4 rounded-md bg-bg p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="inline-flex items-center gap-1 rounded-full bg-success-soft px-3 py-1 text-caption text-ink"><x-icon name="shield-check" :size="20" class="text-success" />{{ __('site.home.results_badge') }}</span>
                    <span class="text-caption text-ink-muted">{{ collect([$r['city'], $r['month'] ? __('site.home.results_session', ['month' => $r['month']]) : null])->filter()->join(' · ') ?: __('site.home.results_anon') }}</span>
                </div>
                <dl class="grid grid-cols-2 gap-2">
                    @foreach ($r['skills'] as $skill => $s)
                    <div class="flex flex-col gap-1 rounded-sm bg-surface p-3">
                        <dt class="flex items-center gap-2 text-caption text-ink"><span class="size-2.5 rounded-full {{ $dot[$skill] }}" aria-hidden="true"></span>{{ strtoupper($skill) }}</dt>
                        @if ($s)
                        <dd class="text-title-2 text-ink tabular">{{ $s['score'] }}<span class="text-callout text-ink-muted">/{{ $s['max'] }}</span></dd>
                        <dd class="text-caption text-ink-muted tabular">{{ $s['nclc'] ? 'NCLC '.$s['nclc'] : '' }}</dd>
                        @else
                        <dd class="text-callout text-ink-muted">{{ __('site.home.results_pending') }}</dd>
                        @endif
                    </div>
                    @endforeach
                </dl>
                @if (! empty($r['quote']))
                <blockquote class="flex gap-2 text-callout text-ink"><x-icon name="quote" :size="20" class="text-ink-muted" /><p>« {{ $r['quote'] }} »</p></blockquote>
                @endif
            </li>
            @endforeach
        </ul>
        <p class="text-caption text-ink-muted">{{ __('site.home.results_note') }}</p>
    </div>
</section>

{{-- Offre unique --}}
<section id="offre" class="mx-auto flex w-full max-w-admin flex-col gap-8 px-5 py-14 md:px-8" aria-labelledby="price-title">
    <div class="flex max-w-content flex-col gap-2">
        <h2 id="price-title" class="text-title-1 text-ink">{{ __('site.home.price_title') }}</h2>
        <p class="text-body text-ink-muted">{{ __('site.home.price_lead') }}</p>
    </div>
    <div class="grid gap-4 md:grid-cols-2">
        <x-site.tone tone="eo" class="flex flex-col gap-4 p-6">
            <h3 class="flex items-center gap-2 text-title-2"><x-icon name="lock-open" />{{ __('site.home.free_title') }}</h3>
            <p class="text-display tabular">0 FCFA</p>
            <ul class="flex flex-col gap-3">
                @foreach (__('site.home.free') as $line)
                <li class="flex items-start gap-3 text-body"><x-icon name="check" />{{ $line }}</li>
                @endforeach
            </ul>
        </x-site.tone>
        <x-site.tone tone="accent" class="flex flex-col gap-4 p-6">
            <h3 class="flex items-center gap-2 text-title-2"><x-icon name="graduation-cap" />{{ __('site.home.paid_name') }}</h3>
            <p class="flex flex-wrap items-baseline gap-x-2">
                <span class="text-display tabular">{{ Contact::price() }}</span>
                <span class="text-body">{{ __('site.home.paid_period', ['period' => SiteController::period()]) }}</span>
            </p>
            <ul class="flex flex-col gap-3">
                @foreach (__('site.home.paid') as $line)
                <li class="flex items-start gap-3 text-body"><x-icon name="check" />{{ $line }}</li>
                @endforeach
            </ul>
            <p class="flex items-center gap-2 text-callout"><x-icon name="wallet" :size="20" />{{ __('site.home.paid_how') }} {{ __('site.home.no_auto') }}</p>
            <x-site.button :href="route('site.contact')" variant="on-surface" icon="arrow-right" class="mt-auto">{{ __('site.cta.unlock') }}</x-site.button>
        </x-site.tone>
    </div>
</section>

{{-- FAQ : titre à gauche, accordéon à droite --}}
<section class="py-14" aria-labelledby="faq-title">
    <div class="mx-auto grid w-full max-w-admin gap-8 px-5 md:px-8 lg:grid-cols-12">
        <div class="flex flex-col items-start gap-4 lg:col-span-4">
            <h2 id="faq-title" class="text-title-1 text-ink">{{ __('site.home.faq_title') }}</h2>
            <p class="text-body text-ink-muted">{{ __('site.home.faq_lead') }}</p>
            <x-site.button :href="route('site.contact')" variant="secondary" icon="message-circle">{{ __('site.home.faq_cta') }}</x-site.button>
        </div>
        <div class="flex flex-col gap-4 lg:col-span-8">
            @include('site.faq', ['items' => array_slice($faq, 0, 5), 'openFirst' => true])
            <x-site.button :href="route('site.tips').'#faq'" variant="ghost" icon="arrow-right" class="self-start">{{ __('site.cta.tips') }}</x-site.button>
        </div>
    </div>
</section>

{{-- Dernier appel : la même action principale que l'accroche --}}
<section class="mx-auto w-full max-w-admin px-5 pt-14 md:px-8">
    <div class="grid overflow-hidden rounded-lg bg-accent-soft md:grid-cols-2">
        <div class="flex flex-col items-start justify-center gap-4 p-6 md:p-10">
            <h2 class="text-title-1 text-ink">{{ __('site.home.final_title') }}</h2>
            <p class="text-body text-ink-muted">{{ __('site.home.final_lead') }}</p>
            <x-site.button href="/app/objectif" icon="arrow-right">{{ __('site.cta.start') }}</x-site.button>
        </div>
        <figure class="relative aspect-4/3 md:aspect-auto md:min-h-80">
            <x-site.photo name="ensemble" :alt="__('site.home.photo_final')" sizes="(min-width: 768px) 50vw, 100vw" fill />
        </figure>
    </div>
</section>
@endsection
