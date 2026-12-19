@extends('mail.layout')
@section('body')
<p style="margin:0 0 12px;">{{ __('mail.hello', ['name' => $user->first_name]) }}</p>
<p style="margin:0 0 12px;">{{ __('mail.access.intro') }}</p>
<p style="margin:0 0 12px;font-weight:600;">{{ $validity }}</p>
<p style="margin:0;">{{ __('mail.access.advice') }}</p>
@include('mail.button', ['href' => $examsUrl, 'label' => __('mail.access.cta')])
@endsection
