@extends('mail.layout')
@section('body')
@foreach ($paragraphs as $p)
<p style="margin:0 0 12px;">{!! nl2br(e($p)) !!}</p>
@endforeach
@if ($ctaUrl)
@include('mail.button', ['href' => $ctaUrl, 'label' => $ctaLabel])
@endif
@endsection
