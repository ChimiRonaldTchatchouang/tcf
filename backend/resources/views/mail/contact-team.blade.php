@extends('mail.layout')
@section('body')
<p style="margin:0 0 16px;">{{ __('mail.contact.team_intro') }}</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:{{ $theme['surface'] }};border-radius:12px;">
@foreach ($rows as $key => $value)
<tr>
<td style="padding:8px 16px;font-size:13px;color:{{ $theme['ink_muted'] }};vertical-align:top;width:35%;">{{ __('mail.contact.fields.'.$key) }}</td>
<td style="padding:8px 16px;font-size:15px;vertical-align:top;font-variant-numeric:tabular-nums;">{!! nl2br(e($value)) !!}</td>
</tr>
@endforeach
</table>
<p style="margin:12px 0 0;font-size:15px;color:{{ $theme['ink_muted'] }};">{{ $account ? __('mail.contact.account_found', ['email' => $account]) : __('mail.contact.account_missing') }}</p>
@include('mail.button', ['href' => $adminUrl, 'label' => __('mail.contact.team_cta')])
@endsection
