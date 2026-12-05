@extends('public.layout')
@section('content')
<h1>{{ app()->getLocale() === 'sw' ? $need['sw'] : $need['label'] }}</h1>
@include('public.lines')
<h2>{{ __('ui.where') }}</h2>
<form method="post" action="{{ page('results.near', ['need' => $key]) }}" data-locate hidden>
    <input type="hidden" name="latitude"><input type="hidden" name="longitude">
    <button type="submit" class="choice primary">{{ __('ui.use_location') }}</button>
    <p class="note" data-locate-error hidden>{{ __('ui.location_failed') }}</p>
</form>
@forelse ($areas as $county => $list)
    <h3>{{ $county }}</h3>
    <div class="grid">
    @foreach ($list as $area)
        <a class="choice small" href="{{ page('results.area', ['need' => $key, 'area' => $area->id]) }}">{{ $area->name }}</a>
    @endforeach
    </div>
@empty
    <p class="note">{{ __('ui.no_areas') }}</p>
@endforelse
@endsection
