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
    <meta property="og:site_name" content="Trust Learning">
    <meta property="og:title" content="@yield('title', __('site.meta.title'))">
    <meta property="og:description" content="@yield('description', __('site.meta.description'))">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ url('/brand/trust-learning-og.png') }}">
    <meta name="theme-color" content="#0D5B82">
    <link rel="icon" href="/favicon.ico" sizes="32x32">
    <link rel="icon" href="/brand/trust-learning-mark.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/brand/trust-learning-touch-180.png">
    @if ($css = SiteAssets::css())
    <link rel="stylesheet" href="{{ $css }}">
    @endif
    {{-- Effets (fondu au défilement, parallaxe) seulement si le navigateur sait les faire et si la personne n'a pas demandé moins d'animations. --}}
    <script>
        // Thème : clair par défaut, jamais celui du téléphone ; nuit seulement si la personne l'a choisie (clé partagée avec l'app).
        try { if (localStorage.getItem('cap7.theme') === 'dark') document.documentElement.dataset.theme = 'dark'; } catch (e) {}
        if ('IntersectionObserver' in window && !matchMedia('(prefers-reduced-motion: reduce)').matches) document.documentElement.classList.add('fx');
    </script>
</head>
<body class="min-h-dvh bg-bg text-ink">
<a href="#contenu" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-sm focus:bg-bg focus:px-4 focus:py-3 focus:text-headline">{{ __('site.nav.skip') }}</a>

{{-- Barre de navigation flottante : pilule sombre, collée en haut au défilement --}}
<header class="sticky top-0 z-30 px-3 pt-3 md:px-8">
    <div class="relative mx-auto flex min-h-16 w-full max-w-admin items-center justify-between gap-2 rounded-full bg-ink py-2 pr-2 pl-2 text-bg shadow-float md:pl-3">
        <a href="{{ route('home') }}" class="flex min-h-12 items-center gap-2 rounded-full pr-3 text-title-2" aria-label="Trust Learning, {{ __('site.nav.home') }}">
            <img src="/brand/trust-learning-mark.svg" alt="" width="40" height="40" class="rounded-full">
            <span class="text-headline whitespace-nowrap md:text-title-2">Trust Learning</span>
        </a>

        <nav aria-label="{{ __('site.nav.label') }}" class="hidden items-center gap-1 md:flex">
            @foreach ($links as $key => $href)
            <a href="{{ $href }}" @if ($page === $key) aria-current="page" @endif
               class="flex min-h-12 items-center rounded-full px-4 text-headline transition-colors duration-[200ms] {{ $page === $key ? 'bg-ink-muted text-bg' : 'text-line hover:bg-ink-muted hover:text-bg' }}">{{ __('site.nav.'.$key) }}</a>
            @endforeach
        </nav>

        <div class="flex items-center gap-2">
            <button type="button" data-theme-toggle aria-pressed="false" aria-label="{{ __('site.nav.theme') }}" title="{{ __('site.nav.theme') }}"
                    class="flex size-12 items-center justify-center rounded-full text-bg transition-colors duration-[200ms] hover:bg-ink-muted">
                <x-icon name="moon" class="theme-moon" />
                <x-icon name="sun" class="theme-sun" />
            </button>
            <a href="/app/compte?mode=login" class="hidden min-h-12 items-center gap-2 rounded-full bg-bg px-5 text-headline text-ink transition-transform duration-[200ms] hover:-translate-y-0.5 sm:flex"><x-icon name="user-round" :size="20" />{{ __('site.nav.app') }}</a>
            <details class="group md:hidden">
                <summary class="flex size-12 items-center justify-center rounded-full bg-bg text-ink" aria-label="{{ __('site.nav.menu') }}">
                    <x-icon name="menu" class="group-open:hidden" />
                    <x-icon name="x" class="hidden group-open:block" />
                </summary>
                <nav aria-label="{{ __('site.nav.label') }}" class="absolute inset-x-0 top-full mt-2 rounded-lg bg-ink p-2 text-bg shadow-float">
                    <ul class="flex flex-col gap-1">
                        @foreach ($links as $key => $href)
                        <li><a href="{{ $href }}" @if ($page === $key) aria-current="page" @endif
                               class="flex min-h-12 items-center rounded-md px-4 text-headline {{ $page === $key ? 'bg-bg text-ink' : 'text-bg' }}">{{ __('site.nav.'.$key) }}</a></li>
                        @endforeach
                        <li><a href="/app/compte?mode=login" class="flex min-h-12 items-center gap-2 rounded-md px-4 text-headline text-bg"><x-icon name="user-round" :size="20" />{{ __('site.nav.app') }}</a></li>
                    </ul>
                </nav>
            </details>
        </div>
    </div>
</header>

<main id="contenu">
    @yield('content')
</main>

<footer class="mt-16 pb-28 md:pb-12">
    {{-- Grand bloc arrondi : prise de contact rapide (même route que l'assistant WhatsApp) --}}
    <div class="mx-auto w-full max-w-admin px-5 md:px-8">
        <div class="grid gap-8 rounded-lg bg-ink p-6 text-bg md:p-10 lg:grid-cols-2 lg:items-center" data-reveal>
            <div class="flex flex-col gap-3">
                <p class="text-caption text-line">{{ __('site.footer.cta_eyebrow') }}</p>
                <h2 class="text-title-1">{{ __('site.footer.cta_title') }}</h2>
                <p class="text-body text-line">{{ __('site.footer.cta_lead') }}</p>
            </div>
            <form method="post" action="{{ route('site.whatsapp') }}" target="_blank" class="flex flex-col gap-3">
                @csrf
                <input type="hidden" name="need" value="question">
                <div class="hidden" aria-hidden="true"><label>Site <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 [&>*]:min-w-0">
                    <label class="flex flex-col gap-1">
                        <span class="text-callout text-line">{{ __('site.whatsapp.name') }}</span>
                        <input name="name" required maxlength="120" autocomplete="given-name" class="min-h-12 rounded-full border border-ink-muted bg-transparent px-5 text-body text-bg">
                    </label>
                    <label class="flex flex-col gap-1">
                        <span class="text-callout text-line">{{ __('site.whatsapp.phone') }}</span>
                        <input name="phone" type="tel" required maxlength="32" inputmode="tel" autocomplete="tel" class="min-h-12 rounded-full border border-ink-muted bg-transparent px-5 text-body text-bg tabular">
                    </label>
                </div>
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-caption text-line">{{ __('site.footer.cta_hint') }}</p>
                    <button type="submit" class="inline-flex min-h-12 shrink-0 items-center justify-center gap-2 rounded-full bg-bg px-6 text-headline text-ink transition-transform duration-[200ms] hover:-translate-y-0.5 active:opacity-70">
                        <x-icon name="message-circle" :size="20" />{{ __('site.footer.cta_submit') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="mx-auto grid w-full max-w-admin gap-8 px-5 pt-12 md:px-8 lg:grid-cols-12">
        <div class="flex flex-col gap-3 lg:col-span-4">
            <a href="{{ route('home') }}" class="flex w-fit items-center gap-2 text-title-2 text-ink">
                <img src="/brand/trust-learning-mark.svg" alt="" width="32" height="32" class="rounded-sm">
                <span>Trust Learning</span>
            </a>
            <p class="max-w-xs text-callout text-ink-muted">{{ __('site.footer.tagline') }}</p>
        </div>
        <div class="grid grid-cols-2 gap-8 sm:grid-cols-3 lg:col-span-8">
            <nav aria-label="{{ __('site.footer.pages') }}" class="flex flex-col">
                <h2 class="mb-1 text-headline text-ink">{{ __('site.footer.pages') }}</h2>
                @foreach ($links as $key => $href)
                <a href="{{ $href }}" class="flex min-h-12 w-fit items-center text-body text-ink-muted hover:text-ink">{{ __('site.nav.'.$key) }}</a>
                @endforeach
            </nav>
            <nav aria-label="{{ __('site.footer.app') }}" class="flex flex-col">
                <h2 class="mb-1 text-headline text-ink">{{ __('site.footer.app') }}</h2>
                @foreach (['diagnostic' => '/app/objectif', 'space' => '/app/compte?mode=login', 'unlock' => route('site.contact').'#paiement'] as $key => $href)
                <a href="{{ $href }}" class="flex min-h-12 w-fit items-center text-body text-ink-muted hover:text-ink">{{ __('site.footer.app_links.'.$key) }}</a>
                @endforeach
            </nav>
            <div class="col-span-2 flex min-w-0 flex-col sm:col-span-1">
                <h2 class="mb-1 text-headline text-ink">{{ __('site.footer.contact') }}</h2>
                <a href="{{ Contact::whatsappUrl() }}" class="flex min-h-12 w-fit items-center gap-2 text-body text-ink-muted hover:text-ink" rel="noopener"><x-icon name="message-circle" :size="20" /><span class="tabular">{{ Contact::whatsapp() }}</span></a>
                <a href="{{ Contact::phoneHref() }}" class="flex min-h-12 w-fit items-center gap-2 text-body text-ink-muted hover:text-ink"><x-icon name="phone" :size="20" /><span class="tabular">{{ Contact::phone() }}</span></a>
                <a href="mailto:{{ Contact::email() }}" class="flex min-h-12 w-fit max-w-full items-center gap-2 text-body break-all text-ink-muted hover:text-ink"><x-icon name="mail" :size="20" />{{ Contact::email() }}</a>
            </div>
        </div>
    </div>
    <div class="mx-auto mt-8 flex w-full max-w-admin flex-col gap-2 border-t border-line px-5 pt-6 md:px-8">
        <p class="text-caption text-ink-muted">{{ __('site.footer.disclaimer') }}</p>
        <p class="text-caption text-ink-muted">{{ __('site.footer.photos') }}</p>
        <p class="text-caption text-ink-muted">{{ __('site.footer.rights', ['year' => now()->year]) }}</p>
    </div>
</footer>

@include('site.whatsapp')
<script>
    // Bascule jour / nuit (même clé que l'app : le choix suit la personne de la vitrine à l'app).
    (function () {
        var root = document.documentElement;
        document.querySelectorAll('[data-theme-toggle]').forEach(function (button) {
            button.setAttribute('aria-pressed', root.dataset.theme === 'dark' ? 'true' : 'false');
            button.addEventListener('click', function () {
                var dark = root.dataset.theme !== 'dark';
                if (dark) root.dataset.theme = 'dark'; else delete root.dataset.theme;
                try { localStorage.setItem('cap7.theme', dark ? 'dark' : 'light'); } catch (e) {}
                button.setAttribute('aria-pressed', dark ? 'true' : 'false');
            });
        });
    })();
</script>
<script>
    // Fondu à l'entrée et à la sortie de l'écran, parallaxe douce des photos (≥ 768 px). Transformations seules : fluide même sur petit téléphone.
    (function () {
        var root = document.documentElement;
        if (!root.classList.contains('fx')) return;
        var items = document.querySelectorAll('main section, main header, main details[id], main ul.grid > li, main ol > li, footer [data-reveal]');
        items.forEach(function (el) {
            el.setAttribute('data-reveal-item', '');
            var siblings = el.parentElement ? Array.prototype.indexOf.call(el.parentElement.children, el) : 0;
            if (el.tagName === 'LI') el.style.setProperty('--reveal-delay', Math.min(siblings, 3) * 60 + 'ms');
        });
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) { e.target.classList.toggle('is-in', e.isIntersecting); });
        }, { rootMargin: '0px 0px -6% 0px', threshold: 0 });
        document.querySelectorAll('[data-reveal-item]').forEach(function (el) { io.observe(el); });

        if (!matchMedia('(min-width: 768px)').matches) return;
        var layers = Array.prototype.slice.call(document.querySelectorAll('[data-parallax]'));
        var visible = new Set();
        var pio = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) { e.isIntersecting ? visible.add(e.target) : visible.delete(e.target); });
            tick();
        });
        layers.forEach(function (el) { pio.observe(el.parentElement); el._box = el.parentElement; });
        var pending = false;
        function tick() {
            if (pending) return;
            pending = true;
            requestAnimationFrame(function () {
                pending = false;
                var vh = innerHeight;
                layers.forEach(function (el) {
                    if (!visible.has(el._box)) return;
                    var r = el._box.getBoundingClientRect();
                    var progress = Math.max(-1, Math.min(1, (r.top + r.height / 2 - vh / 2) / (vh / 2 + r.height / 2)));
                    el.style.transform = 'translate3d(0,' + (progress * -6).toFixed(2) + '%,0) scale(1.14)';
                });
            });
        }
        addEventListener('scroll', tick, { passive: true });
        addEventListener('resize', tick, { passive: true });
    })();
</script>
</body>
</html>
