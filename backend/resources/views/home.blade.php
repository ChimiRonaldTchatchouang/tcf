<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    <meta name="description" content="{{ __('app.tagline') }}">
    <style>
        :root { --bg:#FFFFFF; --ink:#1D1D1F; --ink-muted:#6E6E73; --accent:#2350E6; --on-accent:#FFFFFF; }
        @media (prefers-color-scheme: dark) { :root { --bg:#0B0B0D; --ink:#F5F5F7; --ink-muted:#A1A1A6; --accent:#6B8CFF; --on-accent:#0B0B0D; } }
        body { margin:0; background:var(--bg); color:var(--ink); font:400 17px/24px -apple-system, BlinkMacSystemFont, "SF Pro Text", Roboto, "Segoe UI", "Helvetica Neue", Arial, sans-serif; }
        main { max-width:640px; margin:0 auto; padding:32px 20px; }
        h1 { font-size:34px; line-height:41px; font-weight:700; margin:0 0 8px; }
        p { color:var(--ink-muted); margin:0 0 24px; }
        a { display:flex; align-items:center; justify-content:center; height:52px; border-radius:10px; background:var(--accent); color:var(--on-accent); font-weight:600; text-decoration:none; }
        a:focus-visible { outline:3px solid var(--accent); outline-offset:3px; }
    </style>
</head>
<body>
<main>
    <h1>{{ config('app.name') }}</h1>
    <p>{{ __('app.tagline') }} {{ __('app.coming_soon') }}</p>
    <a href="{{ route('app') }}">{{ __('app.open_app') }}</a>
</main>
</body>
</html>
