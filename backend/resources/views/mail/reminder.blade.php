@extends('mail.layout')
@section('body')
<p style="margin:0 0 12px;">{{ __('mail.hello', ['name' => $user->first_name]) }}</p>
<p style="margin:0 0 8px;">{{ $intro }}</p>
@include('mail.button', ['href' => $appUrl, 'label' => __('mail.reminder.cta')])
@include('mail.tip', ['tip' => $tip])
@endsection
