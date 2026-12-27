@extends('mail.layout')
@section('body')
<p style="margin:0 0 12px;">{{ __('mail.hello', ['name' => $request->name]) }}</p>
<p style="margin:0 0 12px;">{{ __($request->kind === 'payment' ? 'mail.contact.ack_payment' : 'mail.contact.ack_intro') }}</p>
@if ($request->kind === 'payment' && ! $hasAccount)
<p style="margin:0;">{{ __('mail.contact.ack_account') }}</p>
@include('mail.button', ['href' => $accountUrl, 'label' => __('mail.contact.cta_account')])
@endif
@endsection
