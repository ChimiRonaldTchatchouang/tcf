@extends('site.layout', ['page' => 'tips'])
@section('title', __('site.meta.tips_title'))
@section('description', __('site.meta.tips_description'))
@php
    $t = 'site.tips.';
    $dot = ['co' => 'bg-skill-co', 'ce' => 'bg-skill-ce', 'ee' => 'bg-skill-ee', 'eo' => 'bg-skill-eo'];
@endphp

@section('content')
<div class="mx-auto w-full max-w-admin px-5 pt-10 md:px-8 lg:grid lg:grid-cols-12 lg:gap-10">
    {{-- Sommaire : liste horizontale défilante sur mobile, colonne collante sur grand écran --}}
    <aside class="lg:col-span-3">
        <nav aria-labelledby="toc-title" class="lg:sticky lg:top-24">
            <h2 id="toc-title" class="sr-only lg:not-sr-only lg:mb-2 lg:text-headline lg:text-ink">{{ __($t.'toc') }}</h2>
            <ul class="-mx-5 flex gap-2 overflow-x-auto px-5 pb-2 lg:mx-0 lg:flex-col lg:gap-1 lg:overflow-visible lg:px-0">
                @foreach (__($t.'sections') as $id => $label)
                <li class="shrink-0"><a href="#{{ $id }}" class="flex min-h-12 items-center rounded-full bg-surface px-4 text-callout text-ink hover:bg-line lg:rounded-sm lg:bg-transparent lg:px-3">{{ $label }}</a></li>
                @endforeach
            </ul>
        </nav>
    </aside>

    <div class="flex max-w-content flex-col gap-14 pt-6 lg:col-span-9 lg:max-w-none lg:pt-0">
        <header class="flex max-w-content flex-col gap-2">
            <h1 class="text-display text-ink">{{ __($t.'title') }}</h1>
            <p class="text-body text-ink-muted">{{ __($t.'lead') }}</p>
        </header>

        {{-- Format --}}
        <section id="format" class="flex flex-col gap-4" aria-labelledby="h-format">
            <h2 id="h-format" class="text-title-1 text-ink">{{ __($t.'sections.format') }}</h2>
            <p class="max-w-content text-body text-ink-muted">{{ __($t.'format.lead') }}</p>
            @php([$hSkill, $hFormat, $hDuration, $hNclc] = __($t.'format.head'))
            <ul class="grid gap-3 sm:grid-cols-2">
                @foreach (__($t.'format.rows') as $skill => [$name, $format, $duration])
                @php($band = $bands->get($skill))
                <li class="flex flex-col gap-3 rounded-md border border-line p-4">
                    <h3 class="flex items-center gap-2 text-headline text-ink"><span class="size-2.5 shrink-0 rounded-full {{ $dot[$skill] }}" aria-hidden="true"></span>{{ $name }}</h3>
                    <dl class="grid grid-cols-3 gap-2 text-callout">
                        <div class="flex flex-col"><dt class="text-caption text-ink-muted">{{ $hFormat }}</dt><dd class="text-ink">{{ $format }}</dd></div>
                        <div class="flex flex-col"><dt class="text-caption text-ink-muted">{{ $hDuration }}</dt><dd class="text-ink tabular">{{ $duration }}</dd></div>
                        <div class="flex flex-col"><dt class="text-caption text-ink-muted">{{ $hNclc }}</dt><dd class="text-ink tabular">{{ $band ? __($t.'format.band', ['min' => $band->min_score, 'max' => $band->max_score]).(in_array($skill, ['ee', 'eo'], true) ? ' /20' : ' /699') : __($t.'format.band_missing') }}</dd></div>
                    </dl>
                </li>
                @endforeach
            </ul>
            <h3 class="pt-2 text-title-2 text-ink">{{ __($t.'format.levels_title') }}</h3>
            <ul class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                @foreach (__($t.'format.levels') as [$level, $range, $label])
                <li class="flex flex-col rounded-sm bg-surface p-3">
                    <span class="text-headline text-ink">{{ $level }} <span class="text-callout font-normal text-ink-muted">· {{ $label }}</span></span>
                    <span class="text-callout text-ink tabular">{{ $range }}</span>
                </li>
                @endforeach
            </ul>
            <p class="flex items-start gap-2 rounded-md bg-accent-soft p-4 text-callout text-ink"><x-icon name="info" :size="20" class="mt-0.5 text-accent" />{{ __($t.'format.progressive') }}</p>
            <p class="text-caption text-ink-muted">{{ __($t.'format.source') }}</p>
        </section>

        {{-- Compréhensions --}}
        <section id="comprehension" class="flex flex-col gap-6" aria-labelledby="h-comp">
            <h2 id="h-comp" class="text-title-1 text-ink">{{ __($t.'sections.comprehension') }}</h2>
            <div class="grid gap-4 md:grid-cols-2">
                @foreach (['ce' => 'book-open', 'co' => 'headphones'] as $key => $icon)
                <div class="flex flex-col gap-3 rounded-md bg-surface p-5">
                    <h3 class="flex items-center gap-2 text-title-2 text-ink"><x-icon :name="$icon" class="{{ $key === 'co' ? 'text-skill-co' : 'text-skill-ce' }}" />{{ __($t.'comprehension.'.$key.'_title') }}</h3>
                    <ul class="flex flex-col gap-3">
                        @foreach (__($t.'comprehension.'.$key) as $line)
                        <li class="flex items-start gap-3 text-body text-ink"><x-icon name="check" :size="20" class="mt-0.5 text-accent" />{{ $line }}</li>
                        @endforeach
                    </ul>
                </div>
                @endforeach
            </div>
            <div class="flex flex-col gap-3">
                <h3 class="text-title-2 text-ink">{{ __($t.'comprehension.habits_title') }}</h3>
                <ul class="grid gap-2 sm:grid-cols-2">
                    @foreach (__($t.'comprehension.habits') as $line)
                    <li class="flex items-start gap-3 rounded-sm border border-line p-4 text-callout text-ink"><x-icon name="lightbulb" :size="20" class="text-sun" />{{ $line }}</li>
                    @endforeach
                </ul>
            </div>
        </section>

        {{-- Expression écrite et orale --}}
        @foreach (['writing' => 'skill-ee', 'speaking' => 'skill-eo'] as $part => $color)
        <section id="{{ $part }}" class="flex flex-col gap-6" aria-labelledby="h-{{ $part }}">
            <div class="flex flex-col gap-2">
                <h2 id="h-{{ $part }}" class="text-title-1 text-ink">{{ __($t.'sections.'.$part) }}</h2>
                <p class="max-w-content text-body text-ink-muted">{{ __($t.$part.'.lead') }}</p>
            </div>
            @if ($part === 'writing')
            <div class="flex flex-col gap-3 rounded-md bg-accent-soft p-5">
                <h3 class="text-headline text-ink">{{ __($t.'writing.criteria_title') }}</h3>
                <ul class="grid gap-2 sm:grid-cols-2">
                    @foreach (__($t.'writing.criteria') as $line)
                    <li class="flex items-start gap-3 text-callout text-ink"><x-icon name="list-checks" :size="20" class="text-accent" />{{ $line }}</li>
                    @endforeach
                </ul>
            </div>
            @endif
            <ol class="grid gap-4 lg:grid-cols-3">
                @foreach (__($t.$part.'.tasks') as $task)
                <li class="flex flex-col gap-3 rounded-md border border-line p-5">
                    <div class="flex flex-col gap-1">
                        <h3 class="text-headline text-ink">{{ $task['title'] }}</h3>
                        <p class="flex items-center gap-1 text-caption {{ $part === 'writing' ? 'text-skill-ee' : 'text-skill-eo' }} tabular"><x-icon name="clock" :size="20" />{{ $task['meta'] }}</p>
                    </div>
                    <p class="text-callout text-ink-muted">{{ $task['text'] }}</p>
                    <ol class="flex list-decimal flex-col gap-2 pl-5 text-callout text-ink marker:text-ink-muted">
                        @foreach ($task['plan'] as $step)
                        <li>{{ $step }}</li>
                        @endforeach
                    </ol>
                    @if (! empty($task['tip']))
                    <p class="mt-auto flex items-start gap-2 rounded-sm bg-surface p-3 text-callout text-ink"><x-icon name="lightbulb" :size="20" class="text-sun" />{{ $task['tip'] }}</p>
                    @endif
                </li>
                @endforeach
            </ol>
            @if ($part === 'speaking')
            <div class="flex flex-col gap-3">
                <h3 class="text-title-2 text-ink">{{ __($t.'speaking.attitude_title') }}</h3>
                <ul class="grid gap-2 sm:grid-cols-2">
                    @foreach (__($t.'speaking.attitude') as $line)
                    <li class="flex items-start gap-3 rounded-sm bg-surface p-4 text-callout text-ink"><x-icon name="check" :size="20" class="text-accent" />{{ $line }}</li>
                    @endforeach
                </ul>
            </div>
            @endif
        </section>
        @endforeach

        {{-- Connecteurs logiques --}}
        <section id="connectors" class="flex flex-col gap-4" aria-labelledby="h-connectors">
            <h2 id="h-connectors" class="text-title-1 text-ink">{{ __($t.'sections.connectors') }}</h2>
            <p class="max-w-content text-body text-ink-muted">{{ __($t.'connectors.lead') }}</p>
            <ul class="flex flex-col divide-y divide-line rounded-md border border-line">
                @foreach (__($t.'connectors.rows') as [$use, $words, $example])
                <li class="grid gap-1 p-4 md:grid-cols-12 md:gap-4">
                    <p class="text-headline text-ink md:col-span-3">{{ $use }}</p>
                    <p class="text-body text-ink md:col-span-5">{{ $words }}</p>
                    <p class="text-callout text-ink-muted italic md:col-span-4">{{ $example }}</p>
                </li>
                @endforeach
            </ul>
            <p class="text-callout text-ink-muted">{{ __($t.'connectors.note') }}</p>
        </section>

        {{-- Ponctuation --}}
        <section id="punctuation" class="flex flex-col gap-4" aria-labelledby="h-punct">
            <h2 id="h-punct" class="text-title-1 text-ink">{{ __($t.'sections.punctuation') }}</h2>
            <p class="max-w-content text-body text-ink-muted">{{ __($t.'punctuation.lead') }}</p>
            @php([$hSign, $hBefore, $hAfter] = __($t.'punctuation.head'))
            <ul class="flex flex-col divide-y divide-line rounded-md border border-line">
                @foreach (__($t.'punctuation.rows') as [$sign, $before, $after])
                <li class="grid gap-2 p-4 md:grid-cols-12 md:gap-4">
                    <p class="text-headline text-ink md:col-span-4">{{ $sign }}</p>
                    <p class="text-callout text-ink md:col-span-4"><span class="text-ink-muted">{{ $hBefore }} :</span> {{ $before }}</p>
                    <p class="text-callout text-ink md:col-span-4"><span class="text-ink-muted">{{ $hAfter }} :</span> {{ $after }}</p>
                </li>
                @endforeach
            </ul>
            <p class="flex items-start gap-2 rounded-md bg-accent-soft p-4 text-callout text-ink"><x-icon name="info" :size="20" class="mt-0.5 text-accent" />{{ __($t.'punctuation.note') }}</p>
            <p class="text-callout text-ink-muted">{{ __($t.'punctuation.tip') }}</p>
        </section>

        {{-- Vocabulaire --}}
        <section id="vocabulary" class="flex flex-col gap-4" aria-labelledby="h-vocab">
            <h2 id="h-vocab" class="text-title-1 text-ink">{{ __($t.'sections.vocabulary') }}</h2>
            <p class="max-w-content text-body text-ink-muted">{{ __($t.'vocabulary.lead') }}</p>
            <dl class="grid gap-2 sm:grid-cols-2">
                @foreach (__($t.'vocabulary.items') as [$word, $definition])
                <div class="flex flex-col gap-1 rounded-sm bg-surface p-4">
                    <dt class="text-headline text-ink">{{ $word }}</dt>
                    <dd class="text-callout text-ink-muted">{{ $definition }}</dd>
                </div>
                @endforeach
            </dl>
        </section>

        {{-- FAQ --}}
        <section id="faq" class="flex flex-col gap-4" aria-labelledby="h-faq">
            <h2 id="h-faq" class="text-title-1 text-ink">{{ __($t.'sections.faq') }}</h2>
            <div class="rounded-md border border-line">
                @include('site.faq', ['items' => $faq])
            </div>
        </section>

        <section class="flex flex-col items-start gap-4 rounded-lg bg-accent-soft p-6">
            <h2 class="text-title-1 text-ink">{{ __($t.'cta_title') }}</h2>
            <p class="text-body text-ink-muted">{{ __($t.'cta_lead') }}</p>
            <x-site.button href="/app/objectif" icon="arrow-right">{{ __('site.cta.start') }}</x-site.button>
        </section>
    </div>
</div>
@endsection
