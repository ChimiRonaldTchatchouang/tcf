@extends('mail.layout')
@section('body')
<p style="margin:0 0 12px;">{{ __('mail.otp.intro') }}</p>
<p style="margin:0 0 12px;font-size:34px;font-weight:700;letter-spacing:.2em;font-variant-numeric:tabular-nums;">{{ $code }}</p>
<p style="margin:0 0 12px;">{{ __('mail.otp.expires') }}</p>
<p style="margin:0;color:{{ $theme['ink_muted'] }};font-size:15px;">{{ __('mail.otp.ignore') }}</p>
@endsection
