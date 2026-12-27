<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Trust Learning</title></head>
<body style="margin:0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:17px;line-height:1.5;color:{{ $theme['ink'] }};background:{{ $theme['bg'] }};">
<main style="max-width:560px;margin:0 auto;padding:48px 20px;">
<h1 style="font-size:28px;margin:0 0 12px;">{{ __('mail.unsubscribed.title') }}</h1>
<p style="margin:0 0 20px;">{{ __('mail.unsubscribed.'.$kind) }}</p>
<a href="{{ url('/app/profil') }}" style="color:{{ $theme['accent'] }};font-weight:600;">{{ __('mail.open_app') }}</a>
</main>
</body>
</html>
