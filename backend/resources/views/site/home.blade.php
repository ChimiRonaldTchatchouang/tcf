@extends('site.layout', ['page' => 'home'])
@php
    use App\Http\Controllers\SiteController;
    use App\Support\Contact;
    // Classes écrites en entier pour que Tailwind les trouve.
    $dot = ['co' => 'bg-skill-co', 'ce' => 'bg-skill-ce', 'ee' => 'bg-skill-ee', 'eo' => 'bg-skill-eo'];
    $text = ['co' => 'text-skill-co', 'ce' => 'text-skill-ce', 'ee' => 'text-skill-ee', 'eo' => 'text-skill-eo'];
    $skillIcon = ['co' => 'headphones', 'ce' => 'book-open', 'ee' => 'pen-line', 'eo' => 'mic'];
    $preview = ['co' => [7, 'w-7/12'], 'ce' => [8, 'w-8/12'], 'ee' => [6, 'w-6/12'], 'eo' => [7, 'w-7/12']];
@endphp

@section('content')
{{-- Accroche --}}
<section class="mx-auto grid w-full max-w-admin items-center gap-10 px-5 pt-10 pb-12 md:px-8 lg:grid-cols-12 lg:pt-16 lg:pb-20">
    <div class="flex flex-col gap-6 lg:col-span-7">
        <p class="inline-flex w-fit items-center gap-2 rounded-full bg-accent-soft px-4 py-2 text-callout text-ink">
            <x-icon name="target" :size="20" class="text-accent" />{{ __('site.home.eyebrow') }}
        </p>
        <h1 class="text-display text-ink">
            {{ __('site.home.title_1') }}
            <span class="relative whitespace-nowrap text-accent">{{ __('site.home.title_highlight') }}<span class="absolute inset-x-0 -bottom-1 h-1.5 rounded-full bg-sun" aria-hidden="true"></span></span>
            {{ __('site.home.title_2') }}
        </h1>
        <p class="max-w-content text-body text-ink-muted">{{ __('site.home.lead') }}</p>
        <div class="flex flex-col gap-3 sm:flex-row">
            <x-site.button href="/app/objectif" icon="arrow-right">{{ __('site.cta.start') }}</x-site.button>
            <x-site.button href="/app/compte?mode=login" variant="ghost">{{ __('site.cta.login') }}</x-site.button>
        </div>
        <ul class="flex flex-col gap-2 text-callout text-ink-muted sm:flex-row sm:flex-wrap sm:gap-x-6">
            @foreach (__('site.home.trust') as $line)
            <li class="flex items-center gap-2"><x-icon name="circle-check" :size="20" class="text-success" />{{ $line }}</li>
            @endforeach
        </ul>
    </div>

    {{-- Aperçu de l'app : données d'exemple, annoncées comme telles --}}
    <figure class="lg:col-span-5" aria-label="{{ __('site.home.preview.label') }}">
        <div class="mx-auto flex max-w-sm flex-col gap-4 rounded-lg bg-surface p-5">
            <div class="flex items-center justify-between gap-2">
                <p class="text-headline text-ink">{{ __('site.home.preview.title') }}</p>
                <span class="shrink-0 whitespace-nowrap rounded-full bg-bg px-3 py-1 text-caption text-ink-muted">{{ __('site.home.preview.note') }}</span>
            </div>
            <ul class="flex flex-col gap-3 rounded-md bg-bg p-4">
                @foreach ($preview as $skill => [$nclc, $width])
                <li class="flex flex-col gap-1">
                    <div class="flex items-center justify-between text-callout">
                        <span class="flex items-center gap-2 text-ink"><span class="size-2.5 rounded-full {{ $dot[$skill] }}" aria-hidden="true"></span>{{ strtoupper($skill) }}</span>
                        <span class="text-ink tabular">NCLC {{ $nclc }}</span>
                    </div>
                    <div class="h-2 rounded-full bg-line"><div class="h-2 rounded-full {{ $dot[$skill] }} {{ $width }}"></div></div>
                </li>
                @endforeach
            </ul>
            <div class="flex items-center gap-3 rounded-md bg-bg p-4">
                <x-icon name="calendar-days" class="text-accent" />
                <p class="text-callout text-ink">{{ __('site.home.preview.today') }}</p>
            </div>
            <p class="flex items-center gap-2 text-caption text-ink-muted"><x-icon name="target" :size="20" class="text-sun" />{{ __('site.home.preview.target') }}</p>
        </div>
        <figcaption class="sr-only">{{ __('site.home.preview.label') }}, {{ __('site.home.preview.note') }}</figcaption>
    </figure>
</section>

{{-- Les 4 épreuves --}}
<section class="bg-surface py-14" aria-labelledby="skills-title">
    <div class="mx-auto flex w-full max-w-admin flex-col gap-8 px-5 md:px-8">
        <div class="flex max-w-content flex-col gap-2">
            <h2 id="skills-title" class="text-title-1 text-ink">{{ __('site.home.skills_title') }}</h2>
            <p class="text-body text-ink-muted">{{ __('site.home.skills_lead') }}</p>
        </div>
        <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach (__('site.home.skills') as $skill => $s)
            <li class="flex flex-col gap-3 rounded-md bg-bg p-5">
                <span class="flex size-12 items-center justify-center rounded-full bg-surface {{ $text[$skill] }}"><x-icon :name="$skillIcon[$skill]" /></span>
                <div class="flex flex-col gap-1">
                    <p class="text-caption {{ $text[$skill] }}">{{ strtoupper($skill) }}</p>
                    <h3 class="text-headline text-ink">{{ $s['name'] }}</h3>
                </div>
                <p class="text-callout text-ink-muted">{{ $s['text'] }}</p>
                <p class="mt-auto flex items-center gap-2 text-caption text-ink tabular"><x-icon name="timer" :size="20" class="text-ink-muted" />{{ $s['meta'] }}</p>
            </li>
            @endforeach
        </ul>
    </div>
</section>

{{-- Comment ça marche --}}
<section class="mx-auto flex w-full max-w-admin flex-col gap-8 px-5 py-14 md:px-8" aria-labelledby="steps-title">
    <h2 id="steps-title" class="text-title-1 text-ink">{{ __('site.home.steps_title') }}</h2>
    <ol class="grid gap-4 md:grid-cols-3">
        @foreach (__('site.home.steps') as $i => $step)
        <li class="flex gap-4 rounded-md border border-line p-5 md:flex-col">
            <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-accent-soft text-title-2 text-ink tabular" aria-hidden="true">{{ $i + 1 }}</span>
            <div class="flex flex-col gap-1">
                <h3 class="text-headline text-ink">{{ $step['title'] }}</h3>
                <p class="text-callout text-ink-muted">{{ $step['text'] }}</p>
            </div>
        </li>
        @endforeach
    </ol>
    <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach (__('site.home.features') as $f)
        <li class="flex items-start gap-3">
            <x-icon :name="$f['icon']" class="mt-0.5 text-accent" />
            <div class="flex flex-col gap-1">
                <h3 class="text-headline text-ink">{{ $f['title'] }}</h3>
                <p class="text-callout text-ink-muted">{{ $f['text'] }}</p>
            </div>
        </li>
        @endforeach
    </ul>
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
        <div class="flex flex-col gap-4 rounded-md border border-line p-6">
            <h3 class="flex items-center gap-2 text-title-2 text-ink"><x-icon name="lock-open" class="text-success" />{{ __('site.home.free_title') }}</h3>
            <p class="text-display text-ink tabular">0 FCFA</p>
            <ul class="flex flex-col gap-3">
                @foreach (__('site.home.free') as $line)
                <li class="flex items-start gap-3 text-body text-ink"><x-icon name="check" class="text-success" />{{ $line }}</li>
                @endforeach
            </ul>
        </div>
        <div class="flex flex-col gap-4 rounded-md bg-accent-soft p-6">
            <h3 class="flex items-center gap-2 text-title-2 text-ink"><x-icon name="graduation-cap" class="text-accent" />{{ __('site.home.paid_name') }}</h3>
            <p class="flex flex-wrap items-baseline gap-x-2 text-ink">
                <span class="text-display tabular">{{ Contact::price() }}</span>
                <span class="text-body text-ink-muted">{{ __('site.home.paid_period', ['period' => SiteController::period()]) }}</span>
            </p>
            <ul class="flex flex-col gap-3">
                @foreach (__('site.home.paid') as $line)
                <li class="flex items-start gap-3 text-body text-ink"><x-icon name="check" class="text-accent" />{{ $line }}</li>
                @endforeach
            </ul>
            <p class="flex items-center gap-2 text-callout text-ink"><x-icon name="wallet" :size="20" class="text-ink-muted" />{{ __('site.home.paid_how') }} {{ __('site.home.no_auto') }}</p>
            <x-site.button :href="route('site.contact')" variant="on-surface" icon="arrow-right" class="mt-auto">{{ __('site.cta.unlock') }}</x-site.button>
        </div>
    </div>
</section>

{{-- FAQ courte --}}
<section class="bg-surface py-14" aria-labelledby="faq-title">
    <div class="mx-auto flex w-full max-w-content flex-col gap-6 px-5">
        <h2 id="faq-title" class="text-title-1 text-ink">{{ __('site.home.faq_title') }}</h2>
        @include('site.faq', ['items' => array_slice($faq, 0, 5)])
        <x-site.button :href="route('site.tips').'#faq'" variant="on-surface" icon="arrow-right">{{ __('site.cta.tips') }}</x-site.button>
    </div>
</section>

{{-- Dernier appel : la même action principale que l'accroche --}}
<section class="mx-auto w-full max-w-admin px-5 pt-14 md:px-8">
    <div class="flex flex-col items-start gap-4 rounded-lg bg-accent-soft p-6 md:flex-row md:items-center md:justify-between md:p-10">
        <div class="flex max-w-content flex-col gap-2">
            <h2 class="text-title-1 text-ink">{{ __('site.home.final_title') }}</h2>
            <p class="text-body text-ink-muted">{{ __('site.home.final_lead') }}</p>
        </div>
        <x-site.button href="/app/objectif" icon="arrow-right" class="shrink-0">{{ __('site.cta.start') }}</x-site.button>
    </div>
</section>
@endsection
