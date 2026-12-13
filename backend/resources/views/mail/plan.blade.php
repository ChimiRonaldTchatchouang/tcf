@extends('mail.layout')
@section('body')
<p style="margin:0 0 12px;">{{ __('mail.hello', ['name' => $user->first_name]) }}</p>
@if ($welcome && ! $user->exam_date)
<p style="margin:0 0 16px;">{{ __('mail.plan.intro_welcome_nodate') }}</p>
@include('mail.button', ['href' => $appUrl, 'label' => __('mail.plan.cta_test')])
@else
<p style="margin:0 0 16px;">{{ __($welcome ? 'mail.plan.intro_welcome' : 'mail.plan.intro_updated', ['target' => $user->target_nclc, 'date' => $examDate]) }}</p>

<h2 style="margin:20px 0 8px;font-size:19px;">{{ __('mail.plan.scores') }}</h2>
<table role="presentation" cellpadding="0" cellspacing="0" width="100%"><tr>
@foreach ($scores as $skill => $nclc)
<td style="padding:12px;background:{{ $theme['surface'] }};border-radius:12px;text-align:center;width:33%;">
<div style="font-size:13px;color:{{ $theme['ink_muted'] }};">{{ strtoupper($skill) }}</div>
<div style="font-size:{{ is_int($nclc) ? 22 : 15 }}px;font-weight:700;font-variant-numeric:tabular-nums;">{{ $nclc }}</div>
</td>
@if (! $loop->last)<td style="width:8px;"></td>@endif
@endforeach
</tr></table>
@if ($eePending)
<p style="margin:8px 0 0;font-size:15px;color:{{ $theme['ink_muted'] }};">{{ __('mail.plan.ee_pending') }}</p>
@endif

@endif

@if ($plan)
@if (! $plan->realistic && $plan->suggested_target)
<p style="margin:16px 0 0;padding:12px 14px;background:{{ $theme['accent_soft'] }};border-radius:12px;font-size:15px;">{{ __('mail.plan.unrealistic', ['suggested' => $plan->suggested_target]) }}</p>
@endif
<h2 style="margin:24px 0 4px;font-size:19px;">{{ trans_choice('mail.plan.weeks', $plan->weeks, ['count' => $plan->weeks, 'minutes' => $user->minutes_per_day]) }}</h2>
<ul style="margin:8px 0 0;padding-left:20px;font-size:15px;">
@foreach ($weeks as $w)
<li style="margin:0 0 6px;">{{ $w['line'] }}@foreach ($w['mocks'] as $m)<br><span style="color:{{ $theme['ink_muted'] }};">{{ $m }}</span>@endforeach</li>
@endforeach
</ul>

<h2 style="margin:24px 0 4px;font-size:19px;">{{ __('mail.plan.calendar_title') }}</h2>
<p style="margin:0;">{{ __('mail.plan.calendar_text') }}</p>
@isset($links['daily'])
@include('mail.button', ['href' => $links['daily'], 'label' => __('mail.plan.calendar_daily')])
@endisset
@isset($links['exam'])
<p style="margin:0 0 12px;"><a href="{{ $links['exam'] }}" style="color:{{ $theme['accent'] }};font-weight:600;">{{ __('mail.plan.calendar_exam') }}</a></p>
@endisset
<p style="margin:0;font-size:15px;color:{{ $theme['ink_muted'] }};">{{ __('mail.plan.calendar_ics') }}</p>
@endif
<p style="margin:20px 0 0;"><a href="{{ $appUrl }}" style="color:{{ $theme['accent'] }};font-weight:600;">{{ __('mail.open_app') }}</a></p>
@endsection
