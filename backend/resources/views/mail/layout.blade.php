@php($t = $theme)
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<title>Cap7</title>
</head>
<body style="margin:0;padding:0;background:{{ $t['surface'] }};font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:{{ $t['ink'] }};">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:{{ $t['surface'] }};">
<tr><td align="center" style="padding:24px 12px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:{{ $t['bg'] }};border-radius:16px;">
<tr><td style="padding:28px 28px 8px;">
<a href="{{ $appUrl }}" style="font-size:22px;font-weight:700;color:{{ $t['accent'] }};text-decoration:none;">Cap7</a>
</td></tr>
<tr><td style="padding:8px 28px 28px;font-size:17px;line-height:1.5;">
@yield('body')
</td></tr>
</table>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;">
<tr><td style="padding:16px 28px;font-size:13px;line-height:1.5;color:{{ $t['ink_muted'] }};text-align:center;">
{{ __('mail.footer') }}
@if ($unsubscribeUrl)
<br><a href="{{ $unsubscribeUrl }}" style="color:{{ $t['ink_muted'] }};">{{ __('mail.unsubscribe') }}</a>
@endif
</td></tr>
</table>
</td></tr>
</table>
</body>
</html>
