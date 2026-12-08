@extends('public.layout')
@section('content')
<h1>{{ __('ui.thanks') }}</h1>
<p>{{ __('ui.thanks_note') }}</p>
<a class="choice" href="{{ page('home') }}">{{ __('ui.back_home') }}</a>
@endsection
