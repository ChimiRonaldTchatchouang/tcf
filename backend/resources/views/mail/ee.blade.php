@extends('mail.layout')
@section('body')
<p style="margin:0 0 12px;">{{ __('mail.hello', ['name' => $user->first_name]) }}</p>
<p style="margin:0 0 16px;">{{ $taskNo ? __("mail.{$skill}.intro_task", ['task' => $taskNo]) : __("mail.{$skill}.intro") }}</p>
<table role="presentation" cellpadding="0" cellspacing="0" width="100%"><tr>
<td style="padding:16px;background:{{ $theme['surface'] }};border-radius:12px;text-align:center;width:50%;">
<div style="font-size:13px;color:{{ $theme['ink_muted'] }};">{{ __('mail.score.score') }}</div>
<div style="font-size:28px;font-weight:700;font-variant-numeric:tabular-nums;">{{ $submission->score_20 }}<span style="font-size:15px;color:{{ $theme['ink_muted'] }};"> / 20</span></div>
</td>
<td style="width:8px;"></td>
<td style="padding:16px;background:{{ $theme['surface'] }};border-radius:12px;text-align:center;width:50%;">
<div style="font-size:13px;color:{{ $theme['ink_muted'] }};">{{ __('mail.score.nclc') }}</div>
<div style="font-size:28px;font-weight:700;font-variant-numeric:tabular-nums;">{{ $nclc }}</div>
</td>
</tr></table>
<p style="margin:16px 0 8px;">{{ $summary }}</p>
@if ($steps)
<p style="margin:16px 0 6px;font-weight:600;">{{ __('mail.ee.steps') }}</p>
<ol style="margin:0 0 8px;padding-left:20px;">
@foreach ($steps as $step)<li style="margin:0 0 6px;">{{ $step }}</li>@endforeach
</ol>
@endif
@include('mail.button', ['href' => $resultUrl, 'label' => __('mail.ee.cta')])
<p style="margin:0;font-size:15px;color:{{ $theme['ink_muted'] }};">{{ __("mail.{$skill}.disclaimer") }}</p>
@endsection
