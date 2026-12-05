@extends('public.layout')
@section('content')
<h1>{{ __('ui.tagline') }}</h1>
<div class="pair">
    <a class="line urgent" href="tel:922"><small>{{ __('ui.medical') }}</small><strong>922</strong></a>
    <a class="line urgent" href="tel:999"><small>{{ __('ui.police') }}</small><strong>999</strong></a>
</div>
<h2>{{ __('ui.what') }}</h2>
@foreach (['health', 'fire', 'security'] as $service)
    <a class="choice {{ $service }}" href="{{ page('service', ['service' => $service]) }}">{{ __("ui.$service") }}</a>
@endforeach
@endsection
