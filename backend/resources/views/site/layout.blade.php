@php
    use App\Support\Contact;
    use App\Support\SiteAssets;
    $page = $page ?? 'home';
    $links = ['home' => route('home'), 'tips' => route('site.tips'), 'contact' => route('site.contact')];
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>@yield('title', __('site.meta.title'))</title>
    <meta name="description" content="@yield('description', __('site.meta.description'))">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Cap7">
    <meta property="og:title" content="@yield('title', __('site.meta.title'))">
    <meta property="og:description" content="@yield('description', __('site.meta.description'))">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ url('/brand/cap7-wordmark-400.png') }}">
    <meta name="theme-color" content="#2350E6">
    <link rel="icon" href="/brand/cap7-mark.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/brand/cap7-mark-96.png">
    @if ($css = SiteAssets::css())
    <link rel="stylesheet" href="{{ $css }}">
    @endif
</head>
<body class="min-h-dvh bg-bg text-ink">
<a href="#contenu" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-sm focus:bg-bg focus:px-4 focus:py-3 focus:text-headline">{{ __('site.nav.skip') }}</a>

<header class="sticky top-0 z-30 border-b border-line bg-bg">
    <div class="mx-auto flex min-h-16 w-full max-w-admin items-center justify-between gap-4 px-5 md:px-8">
        <a href="{{ route('home') }}" class="flex min-h-12 items-center gap-2 text-title-2 text-ink" aria-label="Cap7, {{ __('site.nav.home') }}">
            <img src="/brand/cap7-mark.svg" alt="" width="36" height="36" class="rounded-sm">
            <span>Cap7</span>
        </a>

        <nav aria-label="{{ __('site.nav.label') }}" class="hidden items-center gap-1 md:flex">
            @foreach ($links as $key => $href)
            <a href="{{ $href }}" @if ($page === $key) aria-current="page" @endif
               class="flex min-h-12 items-center rounded-sm px-4 text-headline {{ $page === $key ? 'bg-accent-soft text-ink' : 'text-ink-muted hover:text-ink' }}">{{ __('site.nav.'.$key) }}</a>
            @endforeach
        </nav>

        <div class="flex items-center gap-2">
            <a href="/app/compte?mode=login" class="hidden min-h-12 items-center rounded-sm bg-surface px-4 text-headline text-ink hover:bg-line sm:flex">{{ __('site.nav.app') }}</a>
            <details class="group md:hidden">
                <summary class="flex size-12 items-center justify-center rounded-sm bg-surface text-ink" aria-label="{{ __('site.nav.menu') }}">
                    <x-icon name="menu" class="group-open:hidden" />
                    <x-icon name="x" class="hidden group-open:block" />
                </summary>
                <nav aria-label="{{ __('site.nav.label') }}" class="absolute inset-x-0 top-full border-b border-line bg-bg px-5 pt-2 pb-5 shadow-float">
                    <ul class="flex flex-col gap-1">
                        @foreach ($links as $key => $href)
                        <li><a href="{{ $href }}" @if ($page === $key) aria-current="page" @endif
                               class="flex min-h-12 items-center rounded-sm px-4 text-headline {{ $page === $key ? 'bg-accent-soft text-ink' : 'text-ink' }}">{{ __('site.nav.'.$key) }}</a></li>
                        @endforeach
                        <li><a href="/app/compte?mode=login" class="flex min-h-12 items-center rounded-sm px-4 text-headline text-ink">{{ __('site.nav.app') }}</a></li>
                    </ul>
                </nav>
            </details>
        </div>
    </div>
</header>

<main id="contenu">
    @yield('content')
</main>

<footer class="mt-16 bg-surface pb-28 md:pb-12">
    <div class="mx-auto grid w-full max-w-admin gap-8 px-5 pt-12 md:grid-cols-3 md:px-8">
        <div class="flex flex-col gap-3">
            <a href="{{ route('home') }}" class="flex items-center gap-2 text-title-2 text-ink">
                <img src="/brand/cap7-mark.svg" alt="" width="32" height="32" class="rounded-sm">
                <span>Cap7</span>
            </a>
            <p class="text-callout text-ink-muted">{{ __('site.footer.tagline') }}</p>
        </div>
        <nav aria-label="{{ __('site.footer.pages') }}" class="flex flex-col gap-1">
            <h2 class="text-headline text-ink">{{ __('site.footer.pages') }}</h2>
            @foreach ($links as $key => $href)
            <a href="{{ $href }}" class="flex min-h-12 items-center text-body text-ink-muted hover:text-ink">{{ __('site.nav.'.$key) }}</a>
            @endforeach
        </nav>
        <div class="flex flex-col gap-1">
            <h2 class="text-headline text-ink">{{ __('site.footer.contact') }}</h2>
            <a href="{{ Contact::whatsappUrl() }}" class="flex min-h-12 items-center gap-2 text-body text-ink-muted hover:text-ink" rel="noopener"><x-icon name="message-circle" :size="20" /><span>WhatsApp · <span class="tabular">{{ Contact::whatsapp() }}</span></span></a>
            <a href="{{ Contact::phoneHref() }}" class="flex min-h-12 items-center gap-2 text-body text-ink-muted hover:text-ink"><x-icon name="phone" :size="20" /><span class="tabular">{{ Contact::phone() }}</span></a>
            <a href="mailto:{{ Contact::email() }}" class="flex min-h-12 items-center gap-2 text-body break-all text-ink-muted hover:text-ink"><x-icon name="mail" :size="20" />{{ Contact::email() }}</a>
        </div>
    </div>
    <div class="mx-auto flex w-full max-w-admin flex-col gap-2 px-5 pt-8 md:px-8">
        <p class="text-caption text-ink-muted">{{ __('site.footer.disclaimer') }}</p>
        <p class="text-caption text-ink-muted">{{ __('site.footer.photos') }}</p>
        <p class="text-caption text-ink-muted">{{ __('site.footer.rights', ['year' => now()->year]) }}</p>
    </div>
</footer>

@include('site.whatsapp')
</body>
</html>
