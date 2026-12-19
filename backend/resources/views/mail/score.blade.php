@extends('mail.layout')
@section('body')
<p style="margin:0 0 12px;">{{ __('mail.hello', ['name' => $user->first_name]) }}</p>
<p style="margin:0 0 16px;">{{ __('mail.score.intro', ['skill' => $skill]) }}</p>
<table role="presentation" cellpadding="0" cellspacing="0" width="100%"><tr>
<td style="padding:16px;background:{{ $theme['surface'] }};border-radius:12px;text-align:center;width:50%;">
<div style="font-size:13px;color:{{ $theme['ink_muted'] }};">{{ __('mail.score.score') }}</div>
<div style="font-size:28px;font-weight:700;font-variant-numeric:tabular-nums;">{{ $attempt->score }}<span style="font-size:15px;color:{{ $theme['ink_muted'] }};"> / {{ $max }}</span></div>
</td>
<td style="width:8px;"></td>
<td style="padding:16px;background:{{ $theme['surface'] }};border-radius:12px;text-align:center;width:50%;">
<div style="font-size:13px;color:{{ $theme['ink_muted'] }};">{{ __('mail.score.nclc') }}</div>
<div style="font-size:28px;font-weight:700;font-variant-numeric:tabular-nums;">{{ $nclc }}</div>
</td>
</tr></table>
<p style="margin:16px 0 8px;">{{ $verdict }}</p>
@if (! in_array($attempt->skill_code, ['ee', 'eo'], true))
<p style="margin:0 0 8px;font-size:15px;color:{{ $theme['ink_muted'] }};font-variant-numeric:tabular-nums;">
{{ __('mail.score.correct', ['correct' => $attempt->correct, 'total' => 39]) }}
@foreach ($levels as $level => $l) · {{ $level }} {{ $l['correct'] }}/{{ $l['total'] }}@endforeach
</p>
@endif
@include('mail.button', ['href' => $resultUrl, 'label' => $cta])
<p style="margin:0;font-size:15px;color:{{ $theme['ink_muted'] }};">{{ __('mail.score.disclaimer') }}</p>
@endsection
