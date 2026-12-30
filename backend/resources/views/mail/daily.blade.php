@extends('mail.layout')
@section('body')
<p style="margin:0 0 12px;">{{ __('mail.hello', ['name' => $user->first_name]) }}</p>
<p style="margin:0 0 8px;">{{ __('mail.daily.intro', ['minutes' => $user->minutes_per_day, 'skills' => $skills, 'week' => $week, 'phase' => $phase]) }}</p>
@if ($daysLeft !== null && $daysLeft > 0)
<p style="margin:0 0 8px;color:{{ $theme['ink_muted'] }};font-variant-numeric:tabular-nums;">{{ trans_choice('mail.daily.days_left', $daysLeft, ['count' => $daysLeft]) }}</p>
@endif
@if ($mock)
<p style="margin:0 0 8px;">{{ $mock }}</p>
@endif
@include('mail.button', ['href' => $appUrl, 'label' => __('mail.daily.cta')])
@include('mail.tip', ['tip' => $tip])
@endsection
