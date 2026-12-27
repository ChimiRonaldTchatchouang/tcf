@php($t = $theme)
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<title>Trust Learning</title>
</head>
<body style="margin:0;padding:0;background:{{ $t['surface'] }};font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:{{ $t['ink'] }};">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:{{ $t['surface'] }};">
<tr><td align="center" style="padding:24px 12px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:{{ $t['bg'] }};border-radius:16px;">
<tr><td style="padding:28px 28px 8px;">
<a href="{{ $appUrl }}" style="text-decoration:none;"><img src="{{ $signature['wordmark'] }}" width="135" height="52" alt="Trust Learning" style="display:block;border:0;"></a>
</td></tr>
<tr><td style="padding:8px 28px 28px;font-size:17px;line-height:1.5;">
@yield('body')
</td></tr>
<tr><td style="padding:0 28px 28px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:{{ $t['accent_soft'] }};border-radius:12px;">
<tr><td style="padding:16px;font-size:17px;line-height:1.5;color:{{ $t['ink'] }};font-weight:600;">{{ $signature['encouragement'] }}</td></tr>
</table>
<table role="presentation" cellpadding="0" cellspacing="0" style="margin-top:20px;">
<tr>
<td style="vertical-align:top;padding-right:12px;"><img src="{{ $signature['logo'] }}" width="48" height="48" alt="Trust Learning" style="display:block;border:0;border-radius:12px;"></td>
<td style="vertical-align:top;font-size:15px;line-height:1.5;color:{{ $t['ink_muted'] }};">
<span style="font-weight:600;color:{{ $t['ink'] }};">{{ __('mail.signature.team') }}</span><br>
{{ __('mail.signature.tagline') }}<br>
{{ __('mail.signature.phone') }} <a href="{{ $signature['phone_href'] }}" style="color:{{ $t['ink'] }};text-decoration:none;font-variant-numeric:tabular-nums;">{{ $signature['phone'] }}</a>
· <a href="{{ $signature['whatsapp_href'] }}" style="color:{{ $t['accent'] }};">{{ __('mail.signature.whatsapp') }}</a><br>
<a href="mailto:{{ $signature['email'] }}" style="color:{{ $t['ink_muted'] }};">{{ $signature['email'] }}</a> · <a href="{{ $signature['site'] }}" style="color:{{ $t['ink_muted'] }};">tcfacile.com</a>
</td>
</tr>
</table>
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
