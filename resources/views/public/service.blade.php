@extends('public.layout')
@section('title', __("ui.$service").' · Nafasi')
@section('content')
<h1>{{ __("ui.$service") }}</h1>
@foreach ($needs as $key => $need)
    <a class="choice {{ $service }}" href="{{ page('need', ['need' => $key]) }}">{{ app()->getLocale() === 'sw' ? $need['sw'] : $need['label'] }}</a>
@endforeach
@endsection
